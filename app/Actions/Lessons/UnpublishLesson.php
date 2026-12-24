<?php

namespace App\Actions\Lessons;

use App\Enums\LessonStatus;
use App\Enums\ReviewAction;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Takes a lesson offline. Its versions are kept.
 */
class UnpublishLesson
{
    public function handle(User $user, Lesson $lesson): void
    {
        Gate::forUser($user)->authorize('unpublish', $lesson);

        DB::transaction(function () use ($user, $lesson): void {
            $lesson->update(['published_version_id' => null, 'status' => LessonStatus::Draft]);
            $lesson->reviews()->create(['user_id' => $user->id, 'action' => ReviewAction::Unpublished]);
        });
    }
}
