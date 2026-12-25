<?php

namespace App\Models;

use App\Enums\LessonKind;
use App\Enums\LessonStatus;
use Database\Factories\LessonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A lesson. Its blocks are the working copy that staff edit; children see
 * the published version (publishedVersion) only. A chapter's quiz is a
 * lesson of kind "quiz".
 *
 * @property LessonKind $kind
 * @property LessonStatus $status
 * @property Carbon|null $published_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $published_version_id
 */
#[Fillable(['chapter_id', 'kind', 'slug', 'title', 'position', 'status', 'published_at', 'created_by', 'updated_by', 'published_version_id'])]
class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['kind' => 'lesson'];

    /**
     * @return BelongsTo<Chapter, $this>
     */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    /**
     * @return HasMany<LessonBlock, $this>
     */
    public function blocks(): HasMany
    {
        return $this->hasMany(LessonBlock::class)->orderBy('position');
    }

    /**
     * @return HasMany<LessonVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(LessonVersion::class)->orderBy('version');
    }

    /**
     * @return BelongsTo<LessonVersion, $this>
     */
    public function publishedVersion(): BelongsTo
    {
        return $this->belongsTo(LessonVersion::class, 'published_version_id');
    }

    /**
     * @return HasMany<ContentReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(ContentReview::class)->latest('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * A fingerprint of the working copy: what a reviewer sees. Changes with
     * any edit to the fields or blocks (PublishLesson compares it).
     */
    public function revision(): string
    {
        $blocks = $this->blocks()->get()
            ->map(fn (LessonBlock $block): array => [$block->type->value, $block->content, $block->media_id])
            ->all();

        return hash('sha256', (string) json_encode([$this->chapter_id, $this->slug, $this->title, $this->position, $blocks]));
    }

    public function isLive(): bool
    {
        return $this->published_version_id !== null;
    }

    /**
     * Lessons children can see: those with a published version.
     *
     * @param  Builder<Lesson>  $query
     */
    #[Scope]
    protected function live(Builder $query): void
    {
        $query->whereNotNull('published_version_id');
    }

    /**
     * @param  Builder<Lesson>  $query
     */
    #[Scope]
    protected function ofKind(Builder $query, LessonKind $kind): void
    {
        $query->where('kind', $kind);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => LessonKind::class,
            'status' => LessonStatus::class,
            'published_at' => 'datetime',
        ];
    }
}
