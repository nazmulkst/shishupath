<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

/**
 * Any staff member may upload clips and play drafts. Children and parents
 * only ever reach published clips, through the public audio route.
 */
class MediaPolicy
{
    public function view(User $user, Media $media): bool
    {
        return $user->role !== null;
    }

    public function create(User $user): bool
    {
        return $user->role !== null;
    }
}
