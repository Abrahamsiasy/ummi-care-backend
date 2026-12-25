<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WeeklyTip;

class WeeklyTipPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('message_templates.manage') || $user->can('message_templates.approve');
    }

    public function create(User $user): bool
    {
        return $user->can('message_templates.manage');
    }

    public function update(User $user, WeeklyTip $tip): bool
    {
        return $user->can('message_templates.manage');
    }

    public function approve(User $user, WeeklyTip $tip): bool
    {
        return $user->can('message_templates.approve');
    }
}
