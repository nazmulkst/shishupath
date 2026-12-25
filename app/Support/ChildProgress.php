<?php

namespace App\Support;

use App\Enums\LessonKind;
use App\Models\Chapter;
use App\Models\ChildProfile;
use App\Models\Lesson;

/**
 * Reads one child's progress.
 */
final class ChildProgress
{
    /**
     * What a phone needs to draw ticks and stars.
     *
     * @return array{done: list<int>, stars: object}
     */
    public static function forPhone(ChildProfile $child): array
    {
        return ['done' => self::done($child), 'stars' => (object) self::stars($child)];
    }

    /**
     * For the parent: every open chapter of the child's class this year.
     *
     * @return list<array{title: string, position: int, number: string, done: int, total: int, hasQuiz: bool, stars: int}>
     */
    public static function chapters(ChildProfile $child): array
    {
        $done = array_flip(self::done($child));
        $stars = self::stars($child);
        $rows = [];

        $chapters = Chapter::query()
            ->whereHas('course', fn ($query) => $query
                ->where('class_id', $child->class_id)
                ->whereRelation('curriculumYear', 'is_current', true))
            ->with(['course.subject', 'lessons' => fn ($query) => $query->whereNotNull('published_version_id')])
            ->orderBy('course_id')->orderBy('position')
            ->get();

        foreach ($chapters as $chapter) {
            [$quizzes, $lessons] = $chapter->lessons->partition(fn (Lesson $lesson): bool => $lesson->kind === LessonKind::Quiz);

            if ($lessons->isEmpty()) {
                continue;
            }

            $quiz = $quizzes->first();
            $rows[] = [
                'title' => $chapter->title,
                'position' => $chapter->position,
                'number' => $chapter->course->subject->name.' · '.$chapter->course->chapterNumber($chapter->position),
                'done' => $lessons->filter(fn (Lesson $lesson): bool => isset($done[$lesson->id]))->count(),
                'total' => $lessons->count(),
                'hasQuiz' => $quiz !== null,
                'stars' => $quiz === null ? 0 : ($stars[$quiz->id] ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * @return list<int>
     */
    private static function done(ChildProfile $child): array
    {
        return $child->lessonProgress()->whereNotNull('completed_at')->orderBy('lesson_id')->pluck('lesson_id')->all();
    }

    /**
     * The best stars of each quiz.
     *
     * @return array<int, int>
     */
    private static function stars(ChildProfile $child): array
    {
        return $child->attempts()->toBase()->selectRaw('lesson_id, max(stars) as best')
            ->groupBy('lesson_id')->pluck('best', 'lesson_id')->all();
    }
}
