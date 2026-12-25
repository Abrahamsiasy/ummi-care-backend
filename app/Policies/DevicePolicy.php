<?php

namespace App\Policies;

use App\Models\Device;
use App\Models\User;
use App\Services\Access\ScopeResolver;

class DevicePolicy
{
    public function __construct(private ScopeResolver $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('users.manage') || $user->can('users.view');
    }

    public function view(User $user, Device $device): bool
    {
        return $user->can('view', $device->user);
    }

    public function revoke(User $user, Device $device): bool
    {
        return $user->can('users.manage') && $this->scope->canSeeStaff($user, $device->user);
    }
}
