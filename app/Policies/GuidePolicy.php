<?php

namespace App\Policies;

use App\Models\Guide;
use App\Models\User;

class GuidePolicy
{
    public function viewAny(User $user): bool
    {
        return true; // daftar tetap difilter dengan Guide::visibleTo($user)
    }

    public function view(User $user, Guide $guide): bool
    {
        return Guide::visibleTo($user)->whereKey($guide->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Guide $guide): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Guide $guide): bool
    {
        return $user->isAdmin();
    }
}
