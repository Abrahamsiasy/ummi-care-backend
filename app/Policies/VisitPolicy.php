<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Mother;
use App\Models\User;
use App\Models\Visit;
use App\Services\Access\ScopeResolver;
use App\Services\VisitService;

class VisitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('visits.view');
    }

    public function view(User $user, Visit $visit): bool
    {
        return $user->can('visits.view') && $visit->mother->isVisibleTo($user);
    }

    public function create(User $user, Mother $mother): bool
    {
        return $user->can('visits.record') && $user->can('health.record') && $mother->isVisibleTo($user);
    }

    public function update(User $user, Visit $visit): bool
    {
        if (! $visit->mother->isVisibleTo($user)) {
            return false;
        }
        if (app(VisitService::class)->isLocked($visit)) {
            return $user->can('visits.amend_locked');
        }
        if (! $user->can('visits.record')) {
            return false;
        }
        if ((int) $visit->recorded_by === (int) $user->id) {
            return true;
        }

        return $user->hasRoleName(RoleName::Supervisor)
            && in_array($visit->mother->facility_id, app(ScopeResolver::class)->facilityIdsFor($user) ?? [], true);
    }

    public function delete(User $user, Visit $visit): bool
    {
        if (! $visit->mother->isVisibleTo($user)) {
            return false;
        }
        if (app(VisitService::class)->isLocked($visit)) {
            return $user->can('visits.amend_locked');
        }

        return (int) $visit->recorded_by === (int) $user->id || $user->hasRoleName(RoleName::SuperAdmin);
    }

    public function reviewDuplicate(User $user, Visit $visit): bool
    {
        return $visit->mother->isVisibleTo($user)
            && ($user->hasRoleName(RoleName::Supervisor) || $user->can('visits.amend_locked'));
    }

    public function viewSensitive(User $user, Visit $visit): bool
    {
        return $user->can('health.view_sensitive') && $visit->mother->isVisibleTo($user);
    }
}
