<?php

namespace App\Policies;

use App\Models\Delivery;
use App\Models\Mother;
use App\Models\User;

class DeliveryPolicy
{
    public function create(User $user, Mother $mother): bool
    {
        return $user->can('babies.create') && $user->can('health.record') && $mother->isVisibleTo($user);
    }

    public function update(User $user, Delivery $delivery): bool
    {
        return $user->can('babies.update') && $user->can('health.record') && $delivery->mother->isVisibleTo($user);
    }

    public function amendLocked(User $user, Delivery $delivery): bool
    {
        return $user->can('visits.amend_locked') && $delivery->mother->isVisibleTo($user);
    }

    public function delete(User $user, Delivery $delivery): bool
    {
        return $user->can('mothers.delete') && $delivery->mother->isVisibleTo($user);
    }
}
