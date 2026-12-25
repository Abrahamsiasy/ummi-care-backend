<?php

namespace App\Policies;

use App\Models\ConsentText;
use App\Models\User;

class ConsentTextPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('settings.manage') || $user->can('lookups.approve_clinical');
    }

    public function create(User $user): bool
    {
        return $user->can('settings.manage');
    }

    public function update(User $user, ConsentText $text): bool
    {
        return $user->can('settings.manage');
    }

    public function approve(User $user, ConsentText $text): bool
    {
        return $user->can('lookups.approve_clinical');
    }
}
