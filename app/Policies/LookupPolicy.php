<?php

namespace App\Policies;

use App\Models\Lookup;
use App\Models\User;

class LookupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('lookups.manage') || $user->can('lookups.approve_clinical');
    }

    public function create(User $user): bool
    {
        return $user->can('lookups.manage');
    }

    public function update(User $user, Lookup $lookup): bool
    {
        return $user->can('lookups.manage');
    }

    public function delete(User $user, Lookup $lookup): bool
    {
        return $user->can('lookups.manage');
    }

    public function approve(User $user, ?Lookup $lookup = null): bool
    {
        return $user->can('lookups.approve_clinical');
    }
}
