<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * How far a child is in one lesson.
 *
 * @property list<string> $right_questions
 * @property Carbon|null $completed_at
 */
#[Fillable(['lesson_id', 'lesson_version_id', 'right_questions', 'completed_at'])]
class LessonProgress extends Model
{
    protected $table = 'lesson_progress';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['right_questions' => 'array', 'completed_at' => 'datetime'];
    }
}
