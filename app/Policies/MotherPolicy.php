<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Mother;
use App\Models\User;

class MotherPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('mothers.view');
    }

    public function view(User $user, Mother $mother): bool
    {
        return $user->can('mothers.view') && $mother->isVisibleTo($user);
    }

    public function create(User $user): bool
    {
        return $user->can('mothers.create');
    }

    public function update(User $user, Mother $mother): bool
    {
        return $user->can('mothers.update') && $mother->isVisibleTo($user);
    }

    public function delete(User $user, Mother $mother): bool
    {
        return $user->can('mothers.delete') && $mother->isVisibleTo($user);
    }

    public function transfer(User $user, Mother $mother): bool
    {
        return $user->can('mothers.transfer') && $mother->isVisibleTo($user);
    }

    public function assign(User $user, Mother $mother): bool
    {
        return $user->can('mothers.assign') && $mother->isVisibleTo($user);
    }

    public function recordHealth(User $user, Mother $mother): bool
    {
        return $user->can('health.record') && $mother->isVisibleTo($user);
    }

    public function viewSensitive(User $user, Mother $mother): bool
    {
        return $user->can('health.view_sensitive') && $mother->isVisibleTo($user);
    }

    public function sendManual(User $user, Mother $mother): bool
    {
        return $user->can('messages.view_log')
            && $user->can('health.record')
            && $mother->isVisibleTo($user);
    }

    public function overrideRiskNormal(User $user, Mother $mother): bool
    {
        return $this->recordHealth($user, $mother)
            && ($user->hasRoleName(RoleName::Supervisor) || $user->hasRoleName(RoleName::ClinicalLead) || $user->hasRoleName(RoleName::SuperAdmin));
    }

    public function anonymise(User $user): bool
    {
        return $user->can('mothers.delete') || $user->hasRoleName(RoleName::Admin) || $user->hasRoleName(RoleName::SuperAdmin);
    }
}
