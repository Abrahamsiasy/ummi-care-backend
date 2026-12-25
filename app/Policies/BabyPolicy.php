<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Baby;
use App\Models\Mother;
use App\Models\User;
use App\Services\Babies\BabyService;

class BabyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('babies.view');
    }

    public function view(User $user, Baby $baby): bool
    {
        return $user->can('babies.view') && $baby->isVisibleTo($user);
    }

    public function create(User $user, Mother $mother): bool
    {
        return $user->can('babies.create') && $user->can('health.record') && $mother->isVisibleTo($user);
    }

    public function update(User $user, Baby $baby): bool
    {
        return $user->can('babies.update') && $baby->isVisibleTo($user);
    }

    public function updateBirth(User $user, Baby $baby): bool
    {
        if (! $baby->isVisibleTo($user)) {
            return false;
        }
        if (app(BabyService::class)->isEditLocked($baby)) {
            return $user->can('visits.amend_locked');
        }

        return $user->can('babies.update') && $user->can('health.record');
    }

    public function amendLocked(User $user, Baby $baby): bool
    {
        return $user->can('visits.amend_locked') && $baby->isVisibleTo($user);
    }

    public function recordHealth(User $user, Baby $baby): bool
    {
        return $user->can('health.record') && $baby->isVisibleTo($user);
    }

    public function viewSensitive(User $user, Baby $baby): bool
    {
        return $user->can('health.view_sensitive') && $baby->isVisibleTo($user);
    }

    public function changeStatus(User $user, Baby $baby): bool
    {
        return $user->can('babies.update') && $baby->isVisibleTo($user);
    }

    public function markLost(User $user, Baby $baby): bool
    {
        return $this->changeStatus($user, $baby)
            && ($user->hasRoleName(RoleName::Supervisor) || $user->hasRoleName(RoleName::SuperAdmin));
    }
}
