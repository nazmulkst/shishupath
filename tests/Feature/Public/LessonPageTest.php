<?php

namespace Tests\Feature\Public;

use App\Actions\Lessons\SaveLesson;
use App\Actions\Lessons\UnpublishLesson;
use App\Models\Lesson;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LessonPageTest extends TestCase
{
    use RefreshDatabase;

    private const LESSON = '/class-4/math/multiplication/equal-groups';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
    }

    public function test_a_live_lesson_shows_its_published_content(): void
    {
        $this->get(self::LESSON)
            ->assertOk()
            ->assertSee('<html lang="bn">', false)
            ->assertSee('সমান সমান দলে গুণ')
            ->assertSee('রিনার নানুবাড়ির গাছে')
            ->assertSee(__('lesson.characters.guide'))
            ->assertSee('aria-label="'.__('public.baghu').'"', false);
    }

    public function test_draft_edits_are_not_shown_until_published(): void
    {
        $lesson = $this->lesson('equal-groups');
        $editor = User::factory()->editor()->create();

        app(SaveLesson::class)->handle($editor, $lesson, [
            'chapter_id' => $lesson->chapter_id,
            'slug' => $lesson->slug,
            'title' => 'খসড়া শিরোনাম',
            'position' => $lesson->position,
        ], [['type' => 'story', 'data' => ['text' => 'খসড়া গল্প']]]);

        $this->get(self::LESSON)
            ->assertOk()
            ->assertSee('সমান সমান দলে গুণ')
            ->assertDontSee('খসড়া শিরোনাম')
            ->assertDontSee('খসড়া গল্প');
    }

    public function test_an_unpublished_lesson_is_not_found(): void
    {
        app(UnpublishLesson::class)->handle(User::factory()->reviewer()->create(), $this->lesson('equal-groups'));

        $this->get(self::LESSON)->assertNotFound();
        $this->get('/class-4/math/multiplication/no-such-lesson')->assertNotFound();
    }

    public function test_a_chapter_without_live_lessons_is_not_found(): void
    {
        $this->get('/class-4/math/division')->assertNotFound();
        $this->get('/class-4/math/division')->assertSee(__('public.not_found_title'));
    }

    public function test_previous_and_next_links(): void
    {
        $first = route('lesson', [4, 'math', 'multiplication', 'equal-groups']);
        $second = route('lesson', [4, 'math', 'multiplication', '24-times-3']);

        $this->get($first)->assertSee('href="'.$second.'" rel="next"', false)->assertDontSee('rel="prev"', false);
        $this->get($second)->assertSee('href="'.$first.'" rel="prev"', false)->assertDontSee('rel="next"', false);
    }

    public function test_the_chapter_page_lists_live_lessons(): void
    {
        $this->get('/class-4/math/multiplication')
            ->assertOk()
            ->assertSeeInOrder(['সমান সমান দলে গুণ', '২৪ × ৩ তিনভাবে']);
    }

    private function lesson(string $slug): Lesson
    {
        return Lesson::where('slug', $slug)->sole();
    }

    public function test_the_audio_block_plays_english_words_on_tap(): void
    {
        $html = (string) $this->get(self::LESSON)->assertOk()->getContent();

        $this->assertStringContainsString(__('lesson.headings.audio'), $html);
        $this->assertStringContainsString('<p lang="en" class="text-2xl font-bold text-slate-900">equal groups</p>', $html);
        $this->assertStringContainsString('সমান সমান দল', $html);
        $this->assertSame(3, substr_count($html, '<audio controls preload="none"'));
        $this->assertMatchesRegularExpression('#<audio controls preload="none" src="http://[^"]+/audio/[0-9a-f]{64}\.mp3"#', $html);
    }

    public function test_practice_questions_can_be_answered_with_or_without_the_script(): void
    {
        $html = (string) $this->get(self::LESSON)->assertOk()->getContent();

        $this->assertStringContainsString(__('lesson.headings.practice'), $html);
        $this->assertSame(3, substr_count($html, '<form method="post" action="'.url(self::LESSON).'#q-'));
        $this->assertStringContainsString('inputmode="numeric" maxlength="12"', $html);
        $this->assertSame(6, substr_count($html, 'type="radio" name="answer"'));
        $this->assertStringContainsString('data-mistake="8"', $html);
        $this->assertStringNotContainsString('name="_token"', $html);
    }
}
