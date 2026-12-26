<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WebsitePost;

class WebsitePostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('settings.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('settings.manage');
    }

    public function update(User $user, WebsitePost $websitePost): bool
    {
        return $user->can('settings.manage');
    }

    public function delete(User $user, WebsitePost $websitePost): bool
    {
        return $user->can('settings.manage');
    }
}
