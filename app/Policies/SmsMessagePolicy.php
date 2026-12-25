<?php

namespace App\Policies;

use App\Models\Mother;
use App\Models\SmsMessage;
use App\Models\User;

class SmsMessagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('messages.view_log');
    }

    public function view(User $user, SmsMessage $message): bool
    {
        return $user->can('messages.view_log') && $message->mother->isVisibleTo($user);
    }

    public function viewMotherTab(User $user, Mother $mother): bool
    {
        return $user->can('mothers.view') && $mother->isVisibleTo($user);
    }

    public function sendManual(User $user, Mother $mother): bool
    {
        return $user->can('messages.view_log')
            && $user->can('health.record')
            && $mother->isVisibleTo($user);
    }
}
