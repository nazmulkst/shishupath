<?php

namespace App\Actions\Lessons;

use App\Enums\LessonStatus;
use App\Enums\ReviewAction;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RequestLessonChanges
{
    public function handle(User $user, Lesson $lesson, string $note): void
    {
        Gate::forUser($user)->authorize('requestChanges', $lesson);

        if (trim($note) === '') {
            throw ValidationException::withMessages(['note' => __('admin.lessons.note_required')]);
        }

        DB::transaction(function () use ($user, $lesson, $note): void {
            $lesson->update(['status' => LessonStatus::Draft]);
            $lesson->reviews()->create([
                'user_id' => $user->id,
                'action' => ReviewAction::ChangesRequested,
                'note' => trim($note),
            ]);
        });
    }
}
