<?php

namespace App\Policies;

use App\Models\SyncConflict;
use App\Models\User;

class SyncConflictPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('sync_conflicts.resolve');
    }

    public function view(User $user, SyncConflict $conflict): bool
    {
        return $user->can('sync_conflicts.resolve')
            && SyncConflict::query()->visibleTo($user)->whereKey($conflict->id)->exists();
    }

    public function resolve(User $user, SyncConflict $conflict): bool
    {
        return $this->view($user, $conflict);
    }
}
