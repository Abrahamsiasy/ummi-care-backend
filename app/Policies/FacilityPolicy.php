<?php

namespace App\Policies;

use App\Models\Facility;
use App\Models\User;

class FacilityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('facilities.manage');
    }

    public function view(User $user, Facility $facility): bool
    {
        return $user->can('facilities.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('facilities.manage');
    }

    public function update(User $user, Facility $facility): bool
    {
        return $user->can('facilities.manage');
    }

    public function delete(User $user, Facility $facility): bool
    {
        return $user->can('facilities.manage');
    }
}
