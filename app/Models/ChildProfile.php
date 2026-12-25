<?php

namespace App\Models;

use App\Enums\Avatar;
use Database\Factories\ChildProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A child under a parent's account. Not a login. Holds only what CLAUDE.md
 * allows: nickname, avatar, class (and learning progress from Phase 12).
 *
 * @property Avatar $avatar
 */
#[Fillable(['nickname', 'avatar', 'class_id'])]
class ChildProfile extends Model
{
    /** @use HasFactory<ChildProfileFactory> */
    use HasFactory;

    public const MAX_PER_PARENT = 6;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['avatar' => Avatar::class];
    }
}
