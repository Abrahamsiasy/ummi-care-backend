<?php

namespace App\Policies;

use App\Models\PartnerOrganization;
use App\Models\User;

class PartnerOrganizationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('partners.manage');
    }

    public function view(User $user, PartnerOrganization $partner): bool
    {
        return $user->can('partners.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('partners.manage');
    }

    public function update(User $user, PartnerOrganization $partner): bool
    {
        return $user->can('partners.manage');
    }

    public function delete(User $user, PartnerOrganization $partner): bool
    {
        return $user->can('partners.manage');
    }
}
