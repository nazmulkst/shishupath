<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Chapter;
use App\Models\User;

class ChapterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role !== null;
    }

    public function view(User $user, Chapter $chapter): bool
    {
        return $user->role !== null;
    }

    public function create(User $user): bool
    {
        return $user->role !== null;
    }

    public function update(User $user, Chapter $chapter): bool
    {
        return $user->role !== null;
    }

    public function delete(User $user, Chapter $chapter): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
