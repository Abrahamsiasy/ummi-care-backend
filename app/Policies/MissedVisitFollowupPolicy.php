<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\MissedVisitFollowup;
use App\Models\User;

class MissedVisitFollowupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('visits.view');
    }

    public function view(User $user, MissedVisitFollowup $followup): bool
    {
        return $user->can('visits.view') && $followup->mother->isVisibleTo($user);
    }

    public function record(User $user, MissedVisitFollowup $followup): bool
    {
        return $user->can('followups.record') && $followup->mother->isVisibleTo($user);
    }

    public function close(User $user, MissedVisitFollowup $followup): bool
    {
        return $user->can('followups.record')
            && $followup->mother->isVisibleTo($user)
            && ($user->hasRoleName(RoleName::Supervisor) || $user->hasRoleName(RoleName::SuperAdmin));
    }
}
