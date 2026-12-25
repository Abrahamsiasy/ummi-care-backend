<?php

namespace App\Services\Mothers;

use App\Enums\AuditAction;
use App\Enums\MotherStatus;
use App\Enums\RoleName;
use App\Enums\UnassignReason;
use App\Exceptions\DomainException;
use App\Models\Mother;
use App\Models\MotherMidwifeAssignment;
use App\Models\User;
use App\Notifications\MotherAssignedNotification;
use App\Services\Access\ScopeResolver;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

class MotherAssignmentService
{
    public function __construct(
        private ScopeResolver $scope,
        private AuditLogger $audit,
    ) {}

    public function assign(Mother $mother, User $midwife, User $by, bool $primary = false, ?string $note = null): MotherMidwifeAssignment
    {
        $this->assertAssignable($mother, $midwife, $by);

        if ($mother->activeMidwifeAssignments()->where('midwife_id', $midwife->id)->exists()) {
            throw new DomainException(__('mothers.already_assigned'));
        }

        if ($primary) {
            $current = $mother->activeMidwifeAssignments()->where('is_primary', true)->first();
            if ($current) {
                $this->end($current, $by, UnassignReason::Reassigned, false);
            }
        } elseif (! $mother->activeMidwifeAssignments()->where('is_primary', true)->exists() && $mother->status === MotherStatus::Active) {
            $primary = true;
        }

        $row = MotherMidwifeAssignment::query()->create([
            'mother_id' => $mother->id,
            'midwife_id' => $midwife->id,
            'is_primary' => $primary,
            'assigned_at' => now(),
            'assigned_by' => $by->id,
            'note' => $note,
        ]);

        if ($primary) {
            $mother->update(['primary_midwife_id' => $midwife->id]);
        }

        $this->audit->write(AuditAction::Updated, $row);
        $this->scope->forget($midwife);
        $midwife->notify(new MotherAssignedNotification($mother->fresh()));

        return $row;
    }

    public function end(MotherMidwifeAssignment $assignment, User $by, UnassignReason $reason, bool $requireReplacement = true): void
    {
        if ($assignment->unassigned_at) {
            return;
        }

        $mother = $assignment->mother;

        if ($requireReplacement && $assignment->is_primary && $mother->status === MotherStatus::Active) {
            throw new DomainException(__('mothers.primary_required'));
        }

        $assignment->update([
            'unassigned_at' => now(),
            'unassigned_by' => $by->id,
            'unassign_reason' => $reason,
            'is_primary' => false,
        ]);

        $this->audit->write(AuditAction::Updated, $assignment);
        $this->scope->forget($assignment->midwife);
    }

    public function changePrimary(Mother $mother, User $newMidwife, User $by, bool $keepOldOnTeam = true): void
    {
        DB::transaction(function () use ($mother, $newMidwife, $by, $keepOldOnTeam): void {
            $old = $mother->activeMidwifeAssignments()->where('is_primary', true)->first();

            if ($old && $old->midwife_id === $newMidwife->id) {
                return;
            }

            if ($old) {
                $this->end($old, $by, UnassignReason::Reassigned, false);
                if ($keepOldOnTeam) {
                    $this->assign($mother->fresh(), $old->midwife, $by, false);
                }
            }

            $existing = $mother->activeMidwifeAssignments()->where('midwife_id', $newMidwife->id)->first();
            if ($existing) {
                $this->end($existing, $by, UnassignReason::Reassigned, false);
            }

            $this->assign($mother->fresh(), $newMidwife, $by, true);
        });
    }

    public function endAll(Mother $mother, User $by, UnassignReason $reason): void
    {
        $mother->activeMidwifeAssignments()->each(function (MotherMidwifeAssignment $assignment) use ($by, $reason): void {
            $this->end($assignment, $by, $reason, false);
        });
    }

    public function assertCanDeactivate(User $midwife): void
    {
        $count = Mother::query()
            ->where('primary_midwife_id', $midwife->id)
            ->where('status', MotherStatus::Active)
            ->count();

        if ($count > 0) {
            throw new DomainException(__('mothers.cannot_deactivate_primary'));
        }
    }

    public function reassignPrimaryMothers(User $from, User $to, User $by): void
    {
        Mother::query()
            ->where('primary_midwife_id', $from->id)
            ->where('status', MotherStatus::Active)
            ->each(fn (Mother $mother) => $this->changePrimary($mother, $to, $by, false));

        MotherMidwifeAssignment::query()
            ->where('midwife_id', $from->id)
            ->whereNull('unassigned_at')
            ->each(fn (MotherMidwifeAssignment $row) => $this->end($row, $by, UnassignReason::MidwifeLeft, false));
    }

    public function endInactiveOlderThanDays(int $days = 30): void
    {
        Mother::query()
            ->whereIn('status', [MotherStatus::Inactive, MotherStatus::TransferredOut, MotherStatus::Deceased])
            ->where('status_changed_at', '<=', now()->subDays($days))
            ->each(function (Mother $mother): void {
                $actor = $mother->registered_by ? User::query()->find($mother->registered_by) : User::query()->first();
                if ($actor) {
                    $this->endAll($mother, $actor, UnassignReason::MotherInactive);
                }
            });
    }

    private function assertAssignable(Mother $mother, User $midwife, User $by): void
    {
        if (! $midwife->hasRoleName(RoleName::Midwife) && ! $midwife->hasRoleName(RoleName::Supervisor)) {
            throw new DomainException(__('mothers.assignee_must_be_midwife'));
        }

        $clinicIds = $this->scope->facilityIdsFor($midwife) ?? [];
        if (! in_array($mother->facility_id, $clinicIds, true)) {
            throw new DomainException(__('mothers.midwife_not_at_clinic'));
        }

        if ($by->hasRoleName(RoleName::Midwife)
            && $by->id === $midwife->id
            && $mother->activeMidwifeAssignments()->exists()
            && ! $mother->isVisibleTo($by)) {
            throw new DomainException(__('mothers.cannot_self_assign'));
        }
    }
}
