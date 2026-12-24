<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Staff management: admins only.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function view(User $user, User $model): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, User $model): bool
    {
        return $user->role === UserRole::Admin;
    }

    /**
     * An admin cannot delete their own account, so the last admin always stays.
     */
    public function delete(User $user, User $model): bool
    {
        return $user->role === UserRole::Admin && ! $user->is($model);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
