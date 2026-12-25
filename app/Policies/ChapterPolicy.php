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

    /**
     * Chapters have no drafts: their title, summary and address are live as
     * soon as a lesson in them is. So once children can see a chapter, only
     * a reviewer or admin changes it. Editors still set up new chapters.
     */
    public function update(User $user, Chapter $chapter): bool
    {
        if ($user->role === null) {
            return false;
        }

        return $user->role->canPublish() || ! $chapter->lessons()->whereNotNull('published_version_id')->exists();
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
