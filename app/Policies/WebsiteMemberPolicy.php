<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WebsiteMember;

class WebsiteMemberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('settings.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('settings.manage');
    }

    public function update(User $user, WebsiteMember $websiteMember): bool
    {
        return $user->can('settings.manage');
    }

    public function delete(User $user, WebsiteMember $websiteMember): bool
    {
        return $user->can('settings.manage');
    }
}
