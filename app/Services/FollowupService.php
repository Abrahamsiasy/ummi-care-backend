<?php

namespace App\Services;

use App\Enums\FollowupOutcome;
use App\Enums\FollowupStatus;
use App\Enums\RoleName;
use App\Enums\ScheduleItemStatus;
use App\Exceptions\DomainException;
use App\Models\MissedVisitFollowup;
use App\Models\ScheduleItem;
use App\Models\User;
use App\Notifications\FollowupUnreachableNotification;
use App\Notifications\MissedVisitFollowupNotification;
use App\Services\Access\ScopeResolver;
use App\Support\Today;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FollowupService
{
    public function __construct(
        private ScheduleService $schedules,
        private ScopeResolver $scope,
    ) {}

    public function openForMissedItem(int $scheduleItemId): ?MissedVisitFollowup
    {
        $item = ScheduleItem::query()->with('mother.assignedMidwives')->find($scheduleItemId);
        if (! $item || $item->status !== ScheduleItemStatus::Missed) {
            return MissedVisitFollowup::query()->where('schedule_item_id', $scheduleItemId)->first();
        }

        $existing = MissedVisitFollowup::query()->where('schedule_item_id', $item->id)->first();
        if ($existing) {
            return $existing;
        }

        $mother = $item->mother;
        if (! $mother) {
            return null;
        }

        $assignedTo = $mother->primary_midwife_id
            ?? $mother->assignedMidwives->first()?->id;
        if (! $assignedTo) {
            return null;
        }

        $followup = MissedVisitFollowup::query()->create([
            'uuid' => (string) Str::uuid(),
            'schedule_item_id' => $item->id,
            'mother_id' => $mother->id,
            'baby_id' => $item->baby_id,
            'assigned_to' => $assignedTo,
            'status' => FollowupStatus::Open,
            'opened_at' => now(),
        ]);

        $notification = new MissedVisitFollowupNotification($followup->load('mother'));
        $mother->assignedMidwives->each(fn (User $midwife) => $midwife->notify($notification));

        return $followup;
    }

    public function resolveForItem(ScheduleItem $item, string $reason): void
    {
        $followup = MissedVisitFollowup::query()
            ->where('schedule_item_id', $item->id)
            ->where('status', FollowupStatus::Open)
            ->first();

        if (! $followup) {
            return;
        }

        $followup->update([
            'status' => FollowupStatus::Resolved,
            'closed_at' => now(),
            'closed_reason' => $reason,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordAttempt(MissedVisitFollowup $followup, array $data, User $by): MissedVisitFollowup
    {
        if ($followup->status !== FollowupStatus::Open) {
            throw new DomainException(__('visits.followup_not_open'));
        }

        $attemptedAt = Carbon::parse($data['attempted_at'] ?? now());
        if ($attemptedAt->isFuture()) {
            throw new DomainException(__('visits.attempted_at_future'));
        }

        $outcome = FollowupOutcome::from($data['outcome']);
        $reached = in_array($outcome, [FollowupOutcome::ReachedWillCome, FollowupOutcome::ReachedRefused], true);
        if ($reached && empty($data['missed_visit_reason_id'])) {
            throw new DomainException(__('visits.missed_reason_required'));
        }
        if ($outcome === FollowupOutcome::ReachedWillCome) {
            if (empty($data['new_appointment_date'])) {
                throw new DomainException(__('visits.new_appointment_required'));
            }
            if (Today::parse($data['new_appointment_date'])->lt(Today::date())) {
                throw new DomainException(__('schedule.due_today_or_later'));
            }
        }

        return DB::transaction(function () use ($followup, $data, $by, $outcome, $attemptedAt): MissedVisitFollowup {
            $followup->attempts()->create([
                'uuid' => $data['uuid'] ?? (string) Str::uuid(),
                'attempted_at' => $attemptedAt,
                'method' => $data['method'],
                'outcome' => $outcome,
                'missed_visit_reason_id' => $data['missed_visit_reason_id'] ?? null,
                'new_appointment_date' => $data['new_appointment_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $by->id,
            ]);

            if ($outcome === FollowupOutcome::WrongNumber) {
                $followup->mother?->update(['phone_may_be_wrong' => true]);
            }

            if ($outcome === FollowupOutcome::ReachedWillCome && $followup->scheduleItem) {
                $this->schedules->reschedule(
                    $followup->scheduleItem,
                    $data['new_appointment_date'],
                    'Follow-up',
                    $by,
                );
            }

            $closing = [
                FollowupOutcome::MovedAway,
                FollowupOutcome::DeliveredElsewhere,
                FollowupOutcome::MotherDied,
                FollowupOutcome::BabyDied,
            ];
            if (in_array($outcome, $closing, true)) {
                $followup->update([
                    'status' => FollowupStatus::Resolved,
                    'closed_at' => now(),
                    'closed_reason' => $outcome->value,
                ]);
            }

            $max = (int) Settings::get('followup.max_attempts', 3);
            $failed = $followup->attempts()
                ->whereIn('outcome', [FollowupOutcome::NotReached, FollowupOutcome::WrongNumber])
                ->count();
            if ($failed >= $max && $followup->fresh()->status === FollowupStatus::Open) {
                $followup->update([
                    'status' => FollowupStatus::ClosedUnreachable,
                    'closed_at' => now(),
                    'closed_reason' => 'closed_unreachable',
                ]);
                $this->notifySupervisors($followup->fresh(['mother']));
            }

            return $followup->fresh(['attempts', 'mother', 'scheduleItem']);
        });
    }

    public function closeByHand(MissedVisitFollowup $followup, string $reason, User $by): MissedVisitFollowup
    {
        if (! $by->hasRoleName(RoleName::Supervisor) && ! $by->hasRoleName(RoleName::SuperAdmin)) {
            throw new DomainException(__('visits.followup_close_supervisor'), 403);
        }
        if (blank($reason)) {
            throw new DomainException(__('visits.reason_required'));
        }

        $followup->update([
            'status' => FollowupStatus::Resolved,
            'closed_at' => now(),
            'closed_reason' => $reason,
            'updated_by' => $by->id,
        ]);

        return $followup->fresh();
    }

    private function notifySupervisors(MissedVisitFollowup $followup): void
    {
        $mother = $followup->mother;
        if (! $mother) {
            return;
        }

        $notification = new FollowupUnreachableNotification($followup);
        User::query()->role(RoleName::Supervisor->value)->get()
            ->filter(fn (User $supervisor) => in_array($mother->facility_id, $this->scope->facilityIdsFor($supervisor) ?? [], true))
            ->each(fn (User $supervisor) => $supervisor->notify($notification));
    }
}
