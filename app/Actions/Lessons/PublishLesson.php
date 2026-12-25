<?php

namespace App\Actions\Lessons;

use App\Enums\BlockType;
use App\Enums\LessonStatus;
use App\Enums\ReviewAction;
use App\Models\Lesson;
use App\Models\LessonBlock;
use App\Models\LessonVersion;
use App\Models\User;
use App\Policies\LessonPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Publishes the working copy as a new version. Children see that version.
 */
class PublishLesson
{
    /**
     * @param  bool  $audioChecked  The publisher confirms they listened to every clip.
     * @param  string|null  $seen  Lesson::revision() when the reviewer opened it. Publishing
     *                             stops if the lesson changed since, so only what they saw goes live.
     */
    public function handle(User $user, Lesson $lesson, bool $audioChecked = false, ?string $seen = null): LessonVersion
    {
        Gate::forUser($user)->authorize('publish', $lesson);

        $hasAudio = self::checkAudio($lesson);

        if ($hasAudio && ! $audioChecked) {
            throw ValidationException::withMessages(['audio_checked' => __('admin.lessons.audio_not_checked')]);
        }

        $override = $lesson->updated_by === $user->id && LessonPolicy::isSoleAdminPublisher($user);

        return DB::transaction(function () use ($user, $lesson, $override, $hasAudio, $seen): LessonVersion {
            // Nobody saves or submits it while it is being published.
            $locked = Lesson::query()->whereKey($lesson->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== LessonStatus::InReview || ($seen !== null && ! hash_equals($locked->revision(), $seen))) {
                throw ValidationException::withMessages(['lesson' => __('admin.lessons.changed_since_opened')]);
            }

            $version = $this->snapshot($lesson, $user);

            $lesson->reviews()->create([
                'user_id' => $user->id,
                'action' => $override ? ReviewAction::SelfPublishOverride : ReviewAction::Published,
                'note' => $hasAudio ? __('admin.lessons.audio_checked_note') : null,
            ]);

            return $version;
        });
    }

    /**
     * Seeding only: publish sample content with no staff user. Never call
     * this from a request.
     */
    public function asSystem(Lesson $lesson): LessonVersion
    {
        return DB::transaction(fn (): LessonVersion => $this->snapshot($lesson, null));
    }

    /**
     * True if the lesson has audio lines. Every line must have its clip:
     * a child should never meet a line that cannot play.
     */
    public static function checkAudio(Lesson $lesson): bool
    {
        $lines = $lesson->blocks()->get()
            ->filter(fn (LessonBlock $block): bool => $block->type === BlockType::Audio)
            ->flatMap(fn (LessonBlock $block): array => is_array($block->content['lines'] ?? null) ? $block->content['lines'] : []);

        if ($lines->contains(fn (mixed $line): bool => ! is_array($line) || ! is_int($line['audio'] ?? null))) {
            throw ValidationException::withMessages(['audio' => __('admin.lessons.audio_missing')]);
        }

        return $lines->isNotEmpty();
    }

    private function snapshot(Lesson $lesson, ?User $user): LessonVersion
    {
        $version = $lesson->versions()->create([
            'version' => (int) $lesson->versions()->max('version') + 1,
            'title' => $lesson->title,
            'blocks' => $lesson->blocks()->get()
                ->map(fn (LessonBlock $block): array => [
                    'type' => $block->type->value,
                    'content' => $block->content,
                    'media_id' => $block->media_id,
                ])
                ->values()
                ->all(),
            'published_by' => $user?->id,
            'published_at' => now(),
        ]);

        $lesson->update([
            'status' => LessonStatus::Published,
            'published_version_id' => $version->id,
            'published_at' => $version->published_at,
        ]);

        return $version;
    }
}
