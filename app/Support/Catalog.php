<?php

namespace App\Support;

use App\Enums\LessonKind;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Collection;

/**
 * Finds what children may see: the current curriculum year's courses,
 * their chapters, and live (published) lessons only. Anything else is 404.
 */
class Catalog
{
    public function course(int $level, string $subject): Course
    {
        return Course::query()
            ->whereRelation('curriculumYear', 'is_current', true)
            ->whereRelation('schoolClass', 'level', $level)
            ->whereRelation('subject', 'slug', $subject)
            ->with(['schoolClass', 'subject', 'curriculumYear'])
            ->firstOrFail();
    }

    /**
     * Whether children can open any lesson of a class's subject this year.
     */
    public function hasLiveLessons(int $level, string $subject): bool
    {
        return Lesson::query()->live()->ofKind(LessonKind::Lesson)
            ->whereHas('chapter.course', fn ($course) => $course
                ->whereRelation('curriculumYear', 'is_current', true)
                ->whereRelation('schoolClass', 'level', $level)
                ->whereRelation('subject', 'slug', $subject))
            ->exists();
    }

    /**
     * @return Collection<int, Chapter>
     */
    public function chapters(Course $course): Collection
    {
        return $course->chapters()
            ->withCount(['lessons as live_lessons_count' => fn ($query) => $query->whereNotNull('published_version_id')->where('kind', LessonKind::Lesson)])
            ->get();
    }

    public function chapter(Course $course, string $slug): Chapter
    {
        $chapter = $course->chapters()->where('slug', $slug)->firstOrFail();

        abort_if($this->liveLessons($chapter)->isEmpty(), 404);

        return $chapter;
    }

    /**
     * @return Collection<int, Lesson>
     */
    public function liveLessons(Chapter $chapter): Collection
    {
        return $chapter->lessons()->live()->ofKind(LessonKind::Lesson)->with('publishedVersion')->get();
    }

    public function liveLesson(Chapter $chapter, string $slug): Lesson
    {
        return $chapter->lessons()->live()->ofKind(LessonKind::Lesson)->where('slug', $slug)->with('publishedVersion')->firstOrFail();
    }

    public function liveQuiz(Chapter $chapter): ?Lesson
    {
        return $chapter->lessons()->live()->ofKind(LessonKind::Quiz)->with('publishedVersion')->first();
    }
}
