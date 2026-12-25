<?php

namespace App\Services;

use App\Enums\ScheduleItemStatus;
use App\Models\Baby;
use App\Models\Mother;
use App\Models\ScheduleItem;
use App\Models\User;
use App\Support\Today;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class ScheduleQueries
{
    /**
     * @return Collection<int, ScheduleItem>
     */
    public function dueToday(User $user): Collection
    {
        return $this->dueQuery($user)->get();
    }

    /**
     * @return Collection<int, ScheduleItem>
     */
    public function dueThisWeek(User $user): Collection
    {
        $today = Today::date();

        return $this->scoped($user)
            ->where('status', ScheduleItemStatus::Due)
            ->whereDate('window_end', '>=', $today->toDateString())
            ->whereDate('window_end', '<=', $today->addDays(6)->toDateString())
            ->tap(fn (Builder $query) => $this->sortHighRiskThen($query, 'window_end'))
            ->get();
    }

    /**
     * @return Collection<int, ScheduleItem>
     */
    public function missed(User $user, ?int $days = 30): Collection
    {
        $today = Today::date();
        $days ??= 30;

        return $this->scoped($user)
            ->where('status', ScheduleItemStatus::Missed)
            ->whereDate('missed_on', '>=', $today->subDays($days)->toDateString())
            ->tap(fn (Builder $query) => $this->sortHighRiskThen($query, 'missed_on'))
            ->get();
    }

    /**
     * @return Collection<int, ScheduleItem>
     */
    public function upcoming(User $user, int $days = 14): Collection
    {
        $today = Today::date();

        return $this->scoped($user)
            ->where('status', ScheduleItemStatus::Upcoming)
            ->whereDate('window_start', '<=', $today->addDays($days)->toDateString())
            ->orderBy('window_start')
            ->get();
    }

    /**
     * @return Collection<int, ScheduleItem>
     */
    public function forSubject(Model $motherOrBaby): Collection
    {
        $query = ScheduleItem::query()->orderBy('due_date')->orderBy('id');

        if ($motherOrBaby instanceof Baby) {
            return $query->where('subject_type', 'baby')->where('subject_id', $motherOrBaby->id)->get();
        }

        return $query->where('mother_id', $motherOrBaby->id)->where('subject_type', 'mother')->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function worklist(User $user, array $filters = []): Builder
    {
        $query = $this->scoped($user)->with(['mother.facility', 'baby', 'followup', 'completedVisit']);

        if (! empty($filters['facility_id'])) {
            $query->whereHas('mother', fn (Builder $mother) => $mother->where('facility_id', $filters['facility_id']));
        }
        if (! empty($filters['midwife_id'])) {
            $query->whereHas('mother.activeMidwifeAssignments', fn (Builder $assignment) => $assignment->where('midwife_id', $filters['midwife_id']));
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        } else {
            $query->whereIn('status', [ScheduleItemStatus::Due, ScheduleItemStatus::Missed]);
        }
        if (! empty($filters['event_type'])) {
            $query->where('event_type', $filters['event_type']);
        }
        if (! empty($filters['from'])) {
            $query->whereDate('due_date', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('due_date', '<=', $filters['to']);
        }
        if (! empty($filters['high_risk'])) {
            $query->whereHas('mother', fn (Builder $mother) => $mother->where('is_high_risk', true));
        }

        return $query->tap(fn (Builder $inner) => $this->sortHighRiskThen($inner, 'window_end'));
    }

    /**
     * @return Builder<ScheduleItem>
     */
    private function dueQuery(User $user): Builder
    {
        return $this->scoped($user)
            ->where('status', ScheduleItemStatus::Due)
            ->tap(fn (Builder $query) => $this->sortHighRiskThen($query, 'window_end'));
    }

    /**
     * @return Builder<ScheduleItem>
     */
    private function scoped(User $user): Builder
    {
        return ScheduleItem::query()->visibleTo($user)->with(['mother', 'baby']);
    }

    private function sortHighRiskThen(Builder $query, string $column): void
    {
        $query->orderByDesc(
            Mother::query()->select('is_high_risk')->whereColumn('mothers.id', 'schedule_items.mother_id')->limit(1)
        )->orderBy($column);
    }
}
