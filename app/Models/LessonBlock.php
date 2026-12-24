<?php

namespace App\Models;

use App\Enums\BlockType;
use Database\Factories\LessonBlockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property BlockType $type
 * @property array<string, mixed> $content
 * @property int|null $media_id
 */
#[Fillable(['lesson_id', 'type', 'position', 'content', 'media_id'])]
class LessonBlock extends Model
{
    /** @use HasFactory<LessonBlockFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => BlockType::class,
            'content' => 'array',
        ];
    }
}
