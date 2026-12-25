<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Links a parent to an outside sign-in. Stores only the provider's id.
 */
#[Fillable(['provider', 'provider_user_id'])]
class SocialAccount extends Model
{
    public const GOOGLE = 'google';

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
