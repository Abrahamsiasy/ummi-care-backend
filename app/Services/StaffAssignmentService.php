<?php

namespace App\Services;

use App\Enums\FacilityStatus;
use App\Enums\RoleName;
use App\Exceptions\DomainException;
use App\Models\Area;
use App\Models\Facility;
use App\Models\StaffAssignment;
use App\Models\User;
use App\Services\Access\ScopeResolver;
use Illuminate\Support\Carbon;

class StaffAssignmentService
{
    public function __construct(private ScopeResolver $scope) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function assign(User $user, array $data): StaffAssignment
    {
        $role = RoleName::tryFrom((string) $user->roleName());
        $facilityId = $data['facility_id'] ?? null;
        $areaId = $data['area_id'] ?? null;
        $isPrimary = (bool) ($data['is_primary'] ?? false);

        if (in_array($role, [RoleName::Admin, RoleName::ClinicalLead, RoleName::PartnerViewer, RoleName::SuperAdmin], true)) {
            throw new DomainException(__('staff.assignment_not_allowed'));
        }

        if ($facilityId) {
            $facility = Facility::query()->findOrFail($facilityId);
            if ($facility->status !== FacilityStatus::Active) {
                throw new DomainException(__('staff.assignment_inactive_clinic'));
            }
            $areaId = $facility->area_id;
        }

        if ($areaId && ! $facilityId) {
            $area = Area::query()->findOrFail($areaId);
            if (! $area->is_active) {
                throw new DomainException(__('staff.assignment_inactive_area'));
            }
        }

        if (in_array($role, [RoleName::Midwife, RoleName::DataClerk], true) && ! $facilityId) {
            throw new DomainException(__('staff.assignment_clinic_required'));
        }

        if ($role === RoleName::Supervisor && ! $facilityId && ! $areaId) {
            throw new DomainException(__('staff.assignment_clinic_or_area_required'));
        }

        $duplicate = $user->activeAssignments()
            ->where(function ($query) use ($facilityId, $areaId): void {
                if ($facilityId) {
                    $query->where('facility_id', $facilityId);
                } else {
                    $query->whereNull('facility_id')->where('area_id', $areaId);
                }
            })
            ->exists();

        if ($duplicate) {
            throw new DomainException(__('staff.assignment_duplicate'));
        }

        if ($role === RoleName::Midwife && $isPrimary && $user->activeAssignments()->where('is_primary', true)->exists()) {
            throw new DomainException(__('staff.assignment_second_primary'));
        }

        if ($role === RoleName::Midwife && ! $user->activeAssignments()->exists()) {
            $isPrimary = true;
        }

        $assignment = StaffAssignment::query()->create([
            'user_id' => $user->id,
            'facility_id' => $facilityId,
            'area_id' => $areaId,
            'is_primary' => $isPrimary,
            'start_date' => $data['start_date'] ?? now()->toDateString(),
            'notes' => $data['notes'] ?? null,
        ]);

        $this->scope->forget($user);

        return $assignment;
    }

    public function end(StaffAssignment $assignment, ?string $endDate = null): StaffAssignment
    {
        if ($assignment->end_date !== null) {
            return $assignment;
        }

        $assignment->update([
            'end_date' => $endDate ?? now()->toDateString(),
            'is_primary' => false,
        ]);

        $this->scope->forget($assignment->user);

        return $assignment->refresh();
    }

    public function endOpenAssignments(User $user, ?Carbon $on = null): void
    {
        $date = ($on ?? now())->toDateString();

        $user->activeAssignments()->each(function (StaffAssignment $assignment) use ($date): void {
            $this->end($assignment, $date);
        });
    }

    public function assertCreateRules(RoleName $role, ?int $facilityId, ?int $areaId): void
    {
        if ($role === RoleName::Midwife && ! $facilityId) {
            throw new DomainException(__('staff.midwife_needs_primary_clinic'));
        }

        if ($role === RoleName::Supervisor && ! $facilityId && ! $areaId) {
            throw new DomainException(__('staff.supervisor_needs_assignment'));
        }

        if ($role === RoleName::DataClerk && ! $facilityId) {
            throw new DomainException(__('staff.assignment_clinic_required'));
        }
    }
}
