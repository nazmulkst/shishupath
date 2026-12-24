<?php

namespace App\Actions\Lessons;

use App\Enums\LessonStatus;
use App\Enums\ReviewAction;
use App\Models\Lesson;
use App\Models\LessonBlock;
use App\Models\LessonVersion;
use App\Models\User;
use App\Policies\LessonPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Publishes the working copy as a new version. Children see that version.
 */
class PublishLesson
{
    public function handle(User $user, Lesson $lesson): LessonVersion
    {
        Gate::forUser($user)->authorize('publish', $lesson);

        $override = $lesson->updated_by === $user->id && LessonPolicy::isSoleAdminPublisher($user);

        return DB::transaction(function () use ($user, $lesson, $override): LessonVersion {
            $version = $this->snapshot($lesson, $user);

            $lesson->reviews()->create([
                'user_id' => $user->id,
                'action' => $override ? ReviewAction::SelfPublishOverride : ReviewAction::Published,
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
