<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Lesson;
use App\Models\User;

/**
 * Editors write drafts. Only reviewers and admins publish.
 */
class LessonPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role !== null;
    }

    public function view(User $user, Lesson $lesson): bool
    {
        return $user->role !== null;
    }

    public function create(User $user): bool
    {
        return $user->role !== null;
    }

    public function update(User $user, Lesson $lesson): bool
    {
        return $user->role !== null;
    }

    public function publish(User $user, Lesson $lesson): bool
    {
        return $user->role?->canPublish() ?? false;
    }

    public function delete(User $user, Lesson $lesson): bool
    {
        return $user->role === UserRole::Admin;
    }
}
