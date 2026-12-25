<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\ScheduleItem;
use App\Models\User;

class ScheduleItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('visits.view');
    }

    public function view(User $user, ScheduleItem $item): bool
    {
        return ($user->can('mothers.view') || $user->can('babies.view') || $user->can('visits.view'))
            && $item->mother?->isVisibleTo($user);
    }

    public function record(User $user, ScheduleItem $item): bool
    {
        return $user->can('health.record') && $item->mother?->isVisibleTo($user);
    }

    public function add(User $user): bool
    {
        return $user->can('health.record');
    }

    public function cancel(User $user, ScheduleItem $item): bool
    {
        return $user->can('health.record')
            && $item->mother?->isVisibleTo($user)
            && ($user->hasRoleName(RoleName::Supervisor)
                || $user->hasRoleName(RoleName::ClinicalLead)
                || $user->hasRoleName(RoleName::SuperAdmin));
    }

    public function pending(User $user): bool
    {
        return $user->can('schedule_templates.manage');
    }

    public function applyTemplate(User $user): bool
    {
        return $user->can('schedule_templates.approve');
    }
}
