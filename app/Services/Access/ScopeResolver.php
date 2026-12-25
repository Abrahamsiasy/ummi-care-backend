<?php

namespace App\Services\Access;

use App\Enums\RoleName;
use App\Models\Area;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class ScopeResolver
{
    public function facilityIdsFor(User $user): ?array
    {
        return Cache::remember($this->facilityKey($user), 600, function () use ($user) {
            return $this->resolveFacilityIds($user);
        });
    }

    public function areaIdsFor(User $user): ?array
    {
        return Cache::remember($this->areaKey($user), 600, function () use ($user) {
            return $this->resolveAreaIds($user);
        });
    }

    public function canSeeStaff(User $viewer, User $staff): bool
    {
        if ($this->isUnlimited($viewer)) {
            return true;
        }

        if ($viewer->id === $staff->id) {
            return true;
        }

        if (! $viewer->hasRoleName(RoleName::Supervisor)) {
            return false;
        }

        $facilityIds = $this->facilityIdsFor($viewer) ?? [];
        $areaIds = $this->areaIdsFor($viewer) ?? [];

        return $staff->activeAssignments()
            ->where(function ($query) use ($facilityIds, $areaIds): void {
                $query->whereIn('facility_id', $facilityIds ?: [0])
                    ->orWhereIn('area_id', $areaIds ?: [0]);
            })
            ->exists();
    }

    public function motherScopeType(User $user): string
    {
        if ($user->hasRoleName(RoleName::SuperAdmin) || $user->hasRoleName(RoleName::Admin) || $user->hasRoleName(RoleName::ClinicalLead)) {
            return 'all';
        }

        if ($user->hasRoleName(RoleName::Supervisor) || $user->hasRoleName(RoleName::DataClerk)) {
            return 'facilities';
        }

        if ($user->hasRoleName(RoleName::Midwife)) {
            return 'assigned';
        }

        return 'none';
    }

    public function forget(?User $user = null): void
    {
        if ($user) {
            Cache::forget($this->facilityKey($user));
            Cache::forget($this->areaKey($user));

            return;
        }

        foreach (User::query()->pluck('id') as $id) {
            Cache::forget('scope.facilities.'.$id);
            Cache::forget('scope.areas.'.$id);
        }
    }

    public function isUnlimited(User $user): bool
    {
        return $user->hasRoleName(RoleName::SuperAdmin)
            || $user->hasRoleName(RoleName::Admin)
            || $user->hasRoleName(RoleName::ClinicalLead);
    }

    /**
     * @return list<int>|null
     */
    private function resolveFacilityIds(User $user): ?array
    {
        if ($this->isUnlimited($user)) {
            return null;
        }

        if ($user->hasRoleName(RoleName::PartnerViewer) || $user->hasRoleName(RoleName::Mother) || ! $user->roles()->exists()) {
            return [];
        }

        $assignments = $user->activeAssignments()->get();

        if ($user->hasRoleName(RoleName::Midwife) || $user->hasRoleName(RoleName::DataClerk)) {
            return $assignments->pluck('facility_id')->filter()->unique()->values()->all();
        }

        if ($user->hasRoleName(RoleName::Supervisor)) {
            $ids = $assignments->pluck('facility_id')->filter()->all();
            $areaIds = [];

            foreach ($assignments->pluck('area_id')->filter() as $areaId) {
                $area = Area::query()->find($areaId);
                if ($area) {
                    $areaIds = array_merge($areaIds, $area->descendantIds());
                }
            }

            if ($areaIds !== []) {
                $ids = array_merge(
                    $ids,
                    Facility::query()->whereIn('area_id', $areaIds)->pluck('id')->all(),
                );
            }

            return array_values(array_unique(array_map('intval', $ids)));
        }

        return [];
    }

    /**
     * @return list<int>|null
     */
    private function resolveAreaIds(User $user): ?array
    {
        if ($this->isUnlimited($user)) {
            return null;
        }

        if ($user->hasRoleName(RoleName::PartnerViewer) || $user->hasRoleName(RoleName::Mother)) {
            return [];
        }

        $assignments = $user->activeAssignments()->get();

        if ($user->hasRoleName(RoleName::Supervisor)) {
            $ids = [];
            foreach ($assignments as $assignment) {
                if ($assignment->area_id) {
                    $area = Area::query()->find($assignment->area_id);
                    if ($area) {
                        $ids = array_merge($ids, $area->descendantIds());
                    }
                }
                if ($assignment->facility_id) {
                    $facility = Facility::query()->find($assignment->facility_id);
                    if ($facility?->area_id) {
                        $ids[] = $facility->area_id;
                    }
                }
            }

            return array_values(array_unique(array_map('intval', $ids)));
        }

        $facilityIds = $this->resolveFacilityIds($user) ?? [];

        return Facility::query()->whereIn('id', $facilityIds ?: [0])->pluck('area_id')->filter()->unique()->values()->all();
    }

    private function facilityKey(User $user): string
    {
        return 'scope.facilities.'.$user->id;
    }

    private function areaKey(User $user): string
    {
        return 'scope.areas.'.$user->id;
    }
}
