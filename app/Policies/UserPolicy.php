<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

/**
 * Admin: kelola semua user.
 * Manager: hanya Engineer dan Viewer yang berbagi project dengannya.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role->isManagerOrAbove();
    }

    public function create(User $actor): bool
    {
        return $actor->role->isManagerOrAbove();
    }

    public function update(User $actor, User $target): bool
    {
        return $this->manages($actor, $target);
    }

    public function delete(User $actor, User $target): bool
    {
        return ! $actor->is($target) && $this->manages($actor, $target);
    }

    /** Peran yang boleh diberikan actor saat membuat/mengubah user. */
    public function assignableRoles(User $actor): array
    {
        return match ($actor->role) {
            Role::Admin => Role::cases(),
            Role::Manager => [Role::Engineer, Role::Viewer],
            default => [],
        };
    }

    protected function manages(User $actor, User $target): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        if ($actor->role !== Role::Manager) {
            return false;
        }

        if (! in_array($target->role, [Role::Engineer, Role::Viewer], true)) {
            return false;
        }

        return $actor->projects()
            ->whereHas('users', fn ($q) => $q->whereKey($target->getKey()))
            ->exists();
    }
}
