<?php

namespace App\Services;

use App\Enums\ReferralStatus;
use App\Enums\ScheduleItemStatus;
use App\Enums\Urgency;
use App\Models\Mother;
use App\Models\User;
use App\Models\VisitDangerSign;
use App\Support\DashboardFilters;
use App\Support\Today;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class DashboardHomeLists
{
    public function __construct(private DashboardScope $scope) {}

    /**
     * @return array{due_missed: LengthAwarePaginator, danger_signs: LengthAwarePaginator, overdue_referrals: LengthAwarePaginator}|null
     */
    public function lists(User $user, DashboardFilters $filters): ?array
    {
        if ($this->scope->isPartner($user)) {
            return null;
        }

        if (! $user->can('mothers.view') && ! $this->scope->canSeeIdentifiable($user)) {
            return null;
        }

        return [
            'due_missed' => $this->dueAndMissed($user, $filters),
            'danger_signs' => $this->emergencyDangerSigns($user, $filters),
            'overdue_referrals' => $this->overdueReferrals($user, $filters),
        ];
    }

    public function dueAndMissed(User $user, DashboardFilters $filters): LengthAwarePaginator
    {
        $today = Today::date()->toDateString();

        return $this->scope->scheduleItems($user, $filters)
            ->with(['mother.facility', 'baby'])
            ->where(function (Builder $query) use ($today): void {
                $query->where(function (Builder $due) use ($today): void {
                    $due->where('status', ScheduleItemStatus::Due)
                        ->whereDate('window_start', '<=', $today)
                        ->whereDate('window_end', '>=', $today);
                })->orWhere('status', ScheduleItemStatus::Missed);
            })
            ->orderByDesc(
                Mother::query()->select('is_high_risk')->whereColumn('mothers.id', 'schedule_items.mother_id')->limit(1)
            )
            ->orderBy('window_end')
            ->paginate(20, ['*'], 'due_page')
            ->withQueryString();
    }

    public function emergencyDangerSigns(User $user, DashboardFilters $filters): LengthAwarePaginator
    {
        $from = Today::date()->subDays(7)->toDateString();

        return VisitDangerSign::query()
            ->with(['visit.mother', 'dangerSign'])
            ->where('present', true)
            ->whereHas('dangerSign', fn (Builder $sign) => $sign->where('urgency', Urgency::Emergency))
            ->whereHas('visit', function (Builder $visit) use ($user, $filters, $from): void {
                $visit->whereDate('visit_date', '>=', $from)
                    ->whereHas('mother', function (Builder $mother) use ($user, $filters): void {
                        $mother->whereIn('id', $this->scope->mothers($user, $filters)->select('mothers.id'));
                    });
            })
            ->latest('id')
            ->paginate(20, ['*'], 'danger_page')
            ->withQueryString();
    }

    public function overdueReferrals(User $user, DashboardFilters $filters): LengthAwarePaginator
    {
        return $this->scope->referrals($user, $filters)
            ->with(['mother', 'reason'])
            ->where('status', ReferralStatus::Referred)
            ->whereDate('follow_up_due_date', '<', Today::date()->toDateString())
            ->orderBy('follow_up_due_date')
            ->paginate(20, ['*'], 'referral_page')
            ->withQueryString();
    }
}
