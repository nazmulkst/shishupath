<?php

namespace Tests\Feature\Content;

use App\Enums\BlockType;
use App\Enums\LessonKind;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonBlock;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class SampleChapterLoadsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sample_multiplication_chapter_loads_in_order(): void
    {
        $this->seed(DatabaseSeeder::class);

        $course = Course::query()
            ->whereRelation('curriculumYear', 'year', 2027)
            ->whereRelation('schoolClass', 'level', 4)
            ->whereRelation('subject', 'slug', 'math')
            ->with('chapters.lessons.blocks')
            ->sole();

        $this->assertSame('bn', $course->content_locale);

        $this->assertCount(11, $course->chapters);
        $chapter = $course->chapters->firstWhere('slug', 'multiplication');
        $this->assertNotNull($chapter);
        $this->assertSame('গুণ', $chapter->title);
        $this->assertSame(3, $chapter->position);

        $lessons = $chapter->lessons;
        $this->assertSame(['equal-groups', '24-times-3', 'quiz'], $lessons->pluck('slug')->all());

        $this->assertSame(
            ['objectives', 'story', 'visual', 'explanation', 'steps', 'mistake', 'practice', 'audio', 'summary'],
            $lessons[0]->blocks->map(fn (LessonBlock $block) => $block->type->value)->all(),
        );
        $this->assertSame(
            ['objectives', 'story', 'methods', 'explanation', 'mistake', 'practice', 'audio', 'summary'],
            $lessons[1]->blocks->map(fn (LessonBlock $block) => $block->type->value)->all(),
        );
        $this->assertSame(LessonKind::Quiz, $lessons[2]->kind);
        $this->assertSame(['quiz'], $lessons[2]->blocks->map(fn (LessonBlock $block) => $block->type->value)->all());
    }

    public function test_sample_lessons_are_live_at_version_one(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        foreach (Lesson::all() as $lesson) {
            $this->assertTrue($lesson->isLive());
            $this->assertSame(1, $lesson->publishedVersion?->version);
            $this->assertSame($lesson->blocks()->count(), count($lesson->publishedVersion->blocks));
        }
    }

    public function test_every_sample_block_has_valid_content(): void
    {
        $this->seed(DatabaseSeeder::class);

        $blocks = LessonBlock::all();
        $this->assertNotEmpty($blocks);

        foreach ($blocks as $block) {
            $validator = Validator::make($block->content, $block->type->rules());

            $this->assertTrue(
                $validator->passes(),
                "Block {$block->id} ({$block->type->value}): ".$validator->errors()->toJson(JSON_UNESCAPED_UNICODE),
            );
        }
    }

    public function test_block_rules_reject_missing_content(): void
    {
        foreach (BlockType::cases() as $type) {
            $this->assertTrue(Validator::make([], $type->rules())->fails(), $type->value);
        }
    }
}
