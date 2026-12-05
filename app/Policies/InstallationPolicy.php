<?php

namespace App\Policies;

use App\Models\User;

class InstallationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user): bool
    {
        return true;
    }

    /** Input dan ubah: Admin, Manager, Engineer. */
    public function create(User $user): bool
    {
        return $user->role->canWrite();
    }

    public function update(User $user): bool
    {
        return $user->role->canWrite();
    }

    /** Hapus: Admin dan Manager. */
    public function delete(User $user): bool
    {
        return $user->role->isManagerOrAbove();
    }
}
