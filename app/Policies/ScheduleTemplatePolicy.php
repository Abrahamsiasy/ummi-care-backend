<?php

namespace App\Policies;

use App\Models\ScheduleTemplate;
use App\Models\User;

class ScheduleTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('schedule_templates.manage') || $user->can('schedule_templates.approve');
    }

    public function view(User $user, ScheduleTemplate $template): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('schedule_templates.manage');
    }

    public function update(User $user, ScheduleTemplate $template): bool
    {
        return $user->can('schedule_templates.manage');
    }

    public function approve(User $user, ScheduleTemplate $template): bool
    {
        return $user->can('schedule_templates.approve');
    }
}
