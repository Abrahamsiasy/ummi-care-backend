<?php

namespace App\Policies;

use App\Models\Mother;
use App\Models\Referral;
use App\Models\User;

class ReferralPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('visits.view');
    }

    public function view(User $user, Referral $referral): bool
    {
        return $user->can('visits.view') && $referral->mother->isVisibleTo($user);
    }

    public function create(User $user, Mother $mother): bool
    {
        return $user->can('referrals.manage') && $mother->isVisibleTo($user);
    }

    public function update(User $user, Referral $referral): bool
    {
        return $user->can('referrals.manage') && $referral->mother->isVisibleTo($user);
    }
}
