<?php

namespace App\Policies;

use App\Enums\LessonStatus;
use App\Enums\UserRole;
use App\Models\Lesson;
use App\Models\User;

/**
 * Editors write drafts and send them for review. Only reviewers and admins
 * publish, and never their own last edit (unless an admin is the only one
 * who can publish; that override is logged).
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

    public function submit(User $user, Lesson $lesson): bool
    {
        return $user->role !== null && $lesson->status === LessonStatus::Draft;
    }

    public function requestChanges(User $user, Lesson $lesson): bool
    {
        return ($user->role?->canPublish() ?? false) && $lesson->status === LessonStatus::InReview;
    }

    public function publish(User $user, Lesson $lesson): bool
    {
        if (! ($user->role?->canPublish() ?? false) || $lesson->status !== LessonStatus::InReview) {
            return false;
        }

        return $lesson->updated_by !== $user->id || self::isSoleAdminPublisher($user);
    }

    public function unpublish(User $user, Lesson $lesson): bool
    {
        return ($user->role?->canPublish() ?? false) && $lesson->isLive();
    }

    public function delete(User $user, Lesson $lesson): bool
    {
        return $user->role === UserRole::Admin;
    }

    /**
     * An admin with no other reviewer or admin may publish their own edit.
     */
    public static function isSoleAdminPublisher(User $user): bool
    {
        return $user->role === UserRole::Admin
            && ! User::query()
                ->whereIn('role', [UserRole::Admin, UserRole::Reviewer])
                ->whereKeyNot($user->getKey())
                ->exists();
    }
}
