<?php

namespace App\Policies;

use App\Models\ChildProfile;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Only the child's own parent, never staff. Someone else's child answers
 * "not found", so nobody can learn which profiles exist.
 */
class ChildProfilePolicy
{
    /**
     * Adding needs a confirmed email address or mobile number and a current consent.
     * The limit per parent is checked while saving.
     */
    public function create(User $user): bool
    {
        return $user->isParent() && $user->hasVerifiedContact() && $user->hasCurrentConsent();
    }

    /**
     * Seeing the child's progress.
     */
    public function view(User $user, ChildProfile $child): Response
    {
        return $this->owns($user, $child) ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Changing the profile or adding progress: both need a current consent.
     */
    public function update(User $user, ChildProfile $child): Response
    {
        if (! $this->owns($user, $child)) {
            return Response::denyAsNotFound();
        }

        return $user->hasCurrentConsent() ? Response::allow() : Response::deny();
    }

    /**
     * Deleting never needs a consent.
     */
    public function delete(User $user, ChildProfile $child): Response
    {
        return $this->owns($user, $child) ? Response::allow() : Response::denyAsNotFound();
    }

    private function owns(User $user, ChildProfile $child): bool
    {
        return $user->isParent() && $child->user_id === $user->id;
    }
}
