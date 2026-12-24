<?php

namespace App\Models;

use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['disk', 'path', 'mime_type', 'size_bytes', 'alt_text', 'width', 'height', 'duration_ms'])]
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory;

    protected $table = 'media';

    /**
     * @return HasMany<LessonBlock, $this>
     */
    public function lessonBlocks(): HasMany
    {
        return $this->hasMany(LessonBlock::class);
    }
}
