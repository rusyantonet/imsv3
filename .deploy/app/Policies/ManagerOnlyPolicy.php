<?php

namespace App\Policies;

use App\Models\User;

/** Dasar untuk data master: hanya Admin dan Manager. */
class ManagerOnlyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->isManagerOrAbove();
    }

    public function view(User $user): bool
    {
        return $user->role->isManagerOrAbove();
    }

    public function create(User $user): bool
    {
        return $user->role->isManagerOrAbove();
    }

    public function update(User $user): bool
    {
        return $user->role->isManagerOrAbove();
    }

    public function delete(User $user): bool
    {
        return $user->role->isManagerOrAbove();
    }
}
