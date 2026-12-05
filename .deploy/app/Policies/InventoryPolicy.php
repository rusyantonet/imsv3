<?php

namespace App\Policies;

use App\Models\User;

class InventoryPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user): bool
    {
        return true;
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
