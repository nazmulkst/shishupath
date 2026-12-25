<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One finished quiz of a child, scored by the server. Written only by
 * App\Actions\Progress\SaveProgress.
 *
 * @property Carbon $finished_at
 */
class QuizAttempt extends Model
{
    /**
     * @return HasMany<AttemptAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(AttemptAnswer::class)->orderBy('question_index');
    }

    /**
     * The questions as the child saw them.
     *
     * @return BelongsTo<LessonVersion, $this>
     */
    public function version(): BelongsTo
    {
        return $this->belongsTo(LessonVersion::class, 'lesson_version_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['finished_at' => 'datetime'];
    }
}
