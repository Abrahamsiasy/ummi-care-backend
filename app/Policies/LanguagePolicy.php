<?php

namespace App\Policies;

use App\Models\Language;
use App\Models\User;

class LanguagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('languages.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('languages.manage');
    }

    public function update(User $user, Language $language): bool
    {
        return $user->can('languages.manage');
    }
}
