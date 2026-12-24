<?php

namespace App\Actions\Lessons;

use App\Enums\LessonStatus;
use App\Enums\ReviewAction;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SubmitLessonForReview
{
    public function handle(User $user, Lesson $lesson): void
    {
        Gate::forUser($user)->authorize('submit', $lesson);

        DB::transaction(function () use ($user, $lesson): void {
            $lesson->update(['status' => LessonStatus::InReview]);
            $lesson->reviews()->create(['user_id' => $user->id, 'action' => ReviewAction::Submitted]);
        });
    }
}
