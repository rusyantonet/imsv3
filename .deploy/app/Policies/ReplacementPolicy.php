<?php

namespace App\Policies;

use App\Models\User;

class ReplacementPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role->canWrite();
    }

    public function delete(User $user): bool
    {
        return $user->role->isManagerOrAbove();
    }
}
