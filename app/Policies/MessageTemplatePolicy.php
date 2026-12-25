<?php

namespace App\Policies;

use App\Models\MessageTemplate;
use App\Models\User;

class MessageTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('message_templates.manage') || $user->can('message_templates.approve');
    }

    public function create(User $user): bool
    {
        return $user->can('message_templates.manage');
    }

    public function update(User $user, MessageTemplate $template): bool
    {
        return $user->can('message_templates.manage');
    }

    public function approve(User $user, MessageTemplate $template): bool
    {
        return $user->can('message_templates.approve');
    }
}
