<?php

namespace App\Models;

use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $mime_type
 * @property int $size_bytes
 * @property int|null $duration_ms
 * @property string|null $sha256
 */
#[Fillable(['disk', 'path', 'mime_type', 'size_bytes', 'alt_text', 'width', 'height', 'duration_ms', 'sha256'])]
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

    /**
     * The stored file bytes, or null if this media has none in the database.
     */
    public function bytes(): ?string
    {
        $row = DB::selectOne(
            "select encode(content, 'base64') as content from media_contents where media_id = ?",
            [$this->id],
        );

        return $row === null ? null : (string) base64_decode($row->content, true);
    }

    /**
     * True if a published lesson version plays this clip. Only those are
     * public; drafts are for staff.
     */
    public function isLiveAudio(): bool
    {
        return DB::table('lessons')
            ->join('lesson_versions', 'lesson_versions.id', '=', 'lessons.published_version_id')
            ->whereRaw('lesson_versions.blocks @> ?::jsonb', [
                json_encode([['content' => ['lines' => [['audio' => $this->id]]]]]),
            ])
            ->exists();
    }
}
