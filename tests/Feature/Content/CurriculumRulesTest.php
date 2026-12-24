<?php

namespace Tests\Feature\Content;

use App\Models\Chapter;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonBlock;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurriculumRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_year_class_and_subject_have_only_one_course(): void
    {
        $course = Course::factory()->create();

        $this->expectException(QueryException::class);

        Course::factory()->create([
            'curriculum_year_id' => $course->curriculum_year_id,
            'class_id' => $course->class_id,
            'subject_id' => $course->subject_id,
        ]);
    }

    public function test_a_chapter_with_lessons_cannot_be_deleted(): void
    {
        $chapter = Chapter::factory()->create();
        Lesson::factory()->for($chapter)->create();

        $this->expectException(QueryException::class);

        $chapter->delete();
    }

    public function test_deleting_a_lesson_deletes_its_blocks(): void
    {
        $lesson = Lesson::factory()->create();
        LessonBlock::factory()->count(2)->for($lesson)->create();

        $lesson->delete();

        $this->assertSame(0, LessonBlock::count());
    }

    public function test_live_scope_leaves_out_lessons_without_a_published_version(): void
    {
        $published = Lesson::factory()->published()->create();
        Lesson::factory()->create();

        $this->assertSame([$published->id], Lesson::live()->pluck('id')->all());
    }
}
