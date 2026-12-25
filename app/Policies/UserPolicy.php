<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\User;
use App\Services\Access\ScopeResolver;

class UserPolicy
{
    public function __construct(private ScopeResolver $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('users.view');
    }

    public function view(User $user, User $staff): bool
    {
        if ($user->id === $staff->id) {
            return true;
        }

        return $user->can('users.view') && $this->scope->canSeeStaff($user, $staff);
    }

    public function create(User $user): bool
    {
        return $user->can('users.manage');
    }

    public function update(User $user, User $staff): bool
    {
        return $user->can('users.manage') && $this->scope->canSeeStaff($user, $staff);
    }

    public function deactivate(User $user, User $staff): bool
    {
        return $user->id !== $staff->id && $user->can('users.manage');
    }

    public function resetPassword(User $user, User $staff): bool
    {
        if ($user->can('users.manage')) {
            return true;
        }

        return $user->hasRoleName(RoleName::Supervisor) && $this->scope->canSeeStaff($user, $staff);
    }

    public function viewPhoto(User $user, User $staff): bool
    {
        return $user->can('users.view') || $user->id === $staff->id;
    }
}
