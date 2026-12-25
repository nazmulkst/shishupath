<?php

namespace App\Actions\Lessons;

use App\Enums\LessonKind;
use App\Enums\LessonStatus;
use App\Enums\ReviewAction;
use App\Models\Chapter;
use App\Models\Lesson;
use App\Support\LessonBlocks;
use Illuminate\Support\Facades\DB;

/**
 * Puts one lesson or quiz from a content file into the review queue. For
 * the import command only. It never publishes, and never touches a lesson
 * a person has edited.
 */
class ImportLesson
{
    /**
     * @param  list<array{type: string, content: array<mixed>}>  $blocks  Already checked by LessonBlocks::validate().
     * @return 'created'|'updated'|'unchanged'|'skipped'
     */
    public function handle(Chapter $chapter, LessonKind $kind, string $slug, string $title, int $position, array $blocks): string
    {
        return DB::transaction(function () use ($chapter, $kind, $slug, $title, $position, $blocks): string {
            $lesson = Lesson::query()->where('chapter_id', $chapter->id)->where('slug', $slug)->lockForUpdate()->first();
            $isNew = $lesson === null;

            if ($lesson !== null && ($lesson->created_by !== null || $lesson->updated_by !== null || $lesson->kind !== $kind)) {
                return 'skipped';
            }

            $lesson ??= new Lesson(['chapter_id' => $chapter->id, 'kind' => $kind, 'slug' => $slug]);
            $lesson->fill(['title' => $title, 'position' => $position]);

            if (! $isNew && ! $lesson->isDirty() && ! LessonBlocks::differ($lesson, $blocks)) {
                return 'unchanged';
            }

            $lesson->status = LessonStatus::InReview;
            $lesson->save();
            LessonBlocks::replace($lesson, $blocks);
            $lesson->reviews()->create(['action' => ReviewAction::Submitted, 'note' => __('admin.lessons.imported_note')]);

            return $isNew ? 'created' : 'updated';
        });
    }
}
