<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\StaffDocument;
use App\Models\User;
use App\Services\Access\ScopeResolver;
use App\Services\Settings;

class StaffDocumentPolicy
{
    public function __construct(private ScopeResolver $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('staff_documents.verify') || $user->can('users.view');
    }

    public function view(User $user, StaffDocument $document): bool
    {
        $owner = $document->profile->user;

        return $user->id === $owner->id
            || ($user->can('users.view') && $this->scope->canSeeStaff($user, $owner));
    }

    public function create(User $user, ?User $staff = null): bool
    {
        if ($user->can('staff_documents.manage')) {
            return true;
        }

        return $staff !== null
            && $user->id === $staff->id
            && (bool) Settings::get('staff.allow_self_upload', true);
    }

    public function verify(User $user, StaffDocument $document): bool
    {
        if (! $user->can('staff_documents.verify')) {
            return false;
        }

        $owner = $document->profile->user;

        if ($owner->id === $user->id) {
            return false;
        }

        if ($user->hasRoleName(RoleName::Supervisor)) {
            return $this->scope->canSeeStaff($user, $owner);
        }

        return true;
    }

    public function download(User $user, StaffDocument $document): bool
    {
        return $this->view($user, $document);
    }
}
