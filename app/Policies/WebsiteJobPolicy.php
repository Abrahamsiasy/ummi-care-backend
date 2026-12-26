<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WebsiteJob;

class WebsiteJobPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('settings.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('settings.manage');
    }

    public function update(User $user, WebsiteJob $websiteJob): bool
    {
        return $user->can('settings.manage');
    }

    public function delete(User $user, WebsiteJob $websiteJob): bool
    {
        return $user->can('settings.manage');
    }
}
