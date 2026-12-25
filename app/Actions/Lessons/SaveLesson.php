<?php

namespace App\Actions\Lessons;

use App\Enums\LessonKind;
use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Models\User;
use App\Support\LessonBlocks;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Creates or edits a lesson's working copy (fields and blocks).
 *
 * A real change records who made it and sends the lesson back to draft.
 * The published version, if any, stays live until the next publish.
 */
class SaveLesson
{
    /**
     * @param  array<string, mixed>  $attributes  chapter_id, slug, title, position, and kind for a new lesson
     * @param  array<int|string, mixed>  $blocks  Builder state: [{type, data}, ...]
     */
    public function handle(User $user, ?Lesson $lesson, array $attributes, array $blocks): Lesson
    {
        $lesson === null
            ? Gate::forUser($user)->authorize('create', Lesson::class)
            : Gate::forUser($user)->authorize('update', $lesson);

        $kind = $this->kind($lesson, $attributes['kind'] ?? null);
        $blocks = LessonBlocks::validate($kind, $blocks);

        if ($kind === LessonKind::Quiz) {
            $attributes = ['slug' => LessonKind::QUIZ_SLUG, 'position' => LessonKind::QUIZ_POSITION] + $attributes;
            $this->checkOnlyQuiz($lesson, $attributes);
        } elseif (($attributes['slug'] ?? null) === LessonKind::QUIZ_SLUG) {
            throw ValidationException::withMessages(['slug' => __('admin.quiz.reserved_slug')]);
        }

        return DB::transaction(function () use ($user, $lesson, $attributes, $blocks, $kind): Lesson {
            $lesson ??= new Lesson(['kind' => $kind, 'status' => LessonStatus::Draft, 'created_by' => $user->id]);
            $lesson->fill(collect($attributes)->only(['chapter_id', 'slug', 'title', 'position'])->all());

            // A live lesson's address and place come from these columns, not
            // from its published version: moving it would go live unreviewed.
            if ($lesson->exists && $lesson->isLive() && ! ($user->role?->canPublish() ?? false) && $lesson->isDirty(['chapter_id', 'slug', 'position'])) {
                throw ValidationException::withMessages(['slug' => __('admin.lessons.live_place_locked')]);
            }

            $blocksChanged = ! $lesson->exists || LessonBlocks::differ($lesson, $blocks);

            if ($lesson->isDirty() || $blocksChanged) {
                $lesson->updated_by = $user->id;

                if ($lesson->status !== LessonStatus::Draft) {
                    $lesson->status = LessonStatus::Draft;
                }
            }

            $lesson->save();

            if ($blocksChanged) {
                LessonBlocks::replace($lesson, $blocks);
            }

            return $lesson->refresh();
        });
    }

    /**
     * The kind is chosen once, when the lesson or quiz is created.
     */
    private function kind(?Lesson $lesson, mixed $given): LessonKind
    {
        $kind = match (true) {
            $given instanceof LessonKind => $given,
            $given === null => $lesson->kind ?? LessonKind::Lesson,
            is_string($given) => LessonKind::tryFrom($given),
            default => null,
        };

        if ($kind === null || ($lesson !== null && $lesson->kind !== $kind)) {
            throw ValidationException::withMessages(['kind' => __('admin.quiz.kind_fixed')]);
        }

        return $kind;
    }

    /**
     * A clear message before the unique index would refuse it.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function checkOnlyQuiz(?Lesson $lesson, array $attributes): void
    {
        $exists = Lesson::query()
            ->where('chapter_id', $attributes['chapter_id'] ?? $lesson?->chapter_id)
            ->where('slug', LessonKind::QUIZ_SLUG)
            ->when($lesson !== null, fn ($query) => $query->whereKeyNot($lesson?->id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['chapter_id' => __('admin.quiz.one_per_chapter')]);
        }
    }
}
