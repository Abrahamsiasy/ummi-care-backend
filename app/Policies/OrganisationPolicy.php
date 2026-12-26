<?php

namespace App\Policies;

use App\Models\Organisation;
use App\Models\User;

class OrganisationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('organisations.manage');
    }

    public function view(User $user, Organisation $organisation): bool
    {
        return $user->can('organisations.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('organisations.manage');
    }

    public function update(User $user, Organisation $organisation): bool
    {
        return $user->can('organisations.manage');
    }

    public function delete(User $user, Organisation $organisation): bool
    {
        return $user->can('organisations.manage');
    }
}
