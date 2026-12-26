<?php

namespace App\Policies;

use App\Models\MailboxMessage;
use App\Models\User;

class MailboxMessagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('settings.manage');
    }

    public function view(User $user, MailboxMessage $mailboxMessage): bool
    {
        return $user->can('settings.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('settings.manage');
    }
}
