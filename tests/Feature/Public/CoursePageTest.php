<?php

namespace Tests\Feature\Public;

use App\Actions\Lessons\ImportLesson;
use App\Actions\Lessons\PublishLesson;
use App\Enums\LessonKind;
use App\Models\Chapter;
use App\Models\Lesson;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoursePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
    }

    public function test_it_lists_all_eleven_chapters_in_book_order(): void
    {
        $this->get('/class-4/math')
            ->assertOk()
            ->assertSeeInOrder([
                'অধ্যায় ১', 'সংখ্যা ও স্থানীয় মান',
                'অধ্যায় ৩', 'গুণ',
                'অধ্যায় ১১', 'উপাত্ত সংগ্রহ ও বিন্যস্তকরণ',
            ]);
    }

    public function test_only_chapters_with_live_lessons_are_links(): void
    {
        $response = $this->get('/class-4/math')->assertOk();

        $response->assertSee('href="'.route('chapter', [4, 'math', 'multiplication']).'"', false);
        $response->assertDontSee('href="'.route('chapter', [4, 'math', 'division']).'"', false);
        $this->assertSame(10, substr_count((string) $response->getContent(), __('public.coming_soon')));
    }

    public function test_unknown_class_or_subject_is_not_found(): void
    {
        $this->get('/class-5/math')->assertNotFound();
        $this->get('/class-4/science')->assertNotFound();
    }

    public function test_the_home_page_links_to_class_4_math(): void
    {
        $this->get('/')->assertOk()->assertSee('href="'.route('course', [4, 'math']).'"', false);
    }

    public function test_the_english_course_lists_its_eighteen_units(): void
    {
        $this->get('/class-4/english')
            ->assertOk()
            ->assertSeeInOrder(['ইউনিট ১', 'Introducing One Another', 'ইউনিট ১৮', 'Caring for Others'])
            ->assertSee('<span class="text-xl font-semibold" lang="en">Have a Great Day</span>', false)
            ->assertDontSee('অধ্যায়');
    }

    public function test_the_home_page_links_to_english_once_a_lesson_is_live(): void
    {
        $link = 'href="'.route('course', [4, 'english']).'"';
        $this->get('/')->assertOk()->assertDontSee($link, false);
        $this->assertSame(2, $this->comingSoonOnHome());

        $unit = Chapter::query()->where('slug', 'have-a-great-day')->firstOrFail();
        $this->publishedLesson($unit);

        $this->get('/')->assertOk()->assertSee($link, false);
        $this->assertSame(1, $this->comingSoonOnHome());
    }

    public function test_the_grammar_course_lists_its_twenty_two_units(): void
    {
        $this->get('/class-4/english-grammar')
            ->assertOk()
            ->assertSee('English Grammar')
            ->assertSeeInOrder(['ইউনিট ১', 'Kinds of Nouns', 'ইউনিট ২২', 'Writing a Diary'])
            ->assertDontSee('অধ্যায়');
    }

    public function test_the_home_page_links_to_grammar_once_a_lesson_is_live(): void
    {
        $link = 'href="'.route('course', [4, 'english-grammar']).'"';
        $this->get('/')->assertOk()->assertSee('English Grammar')->assertDontSee($link, false);

        $unit = Chapter::query()->where('slug', 'kinds-of-nouns')->firstOrFail();
        $this->publishedLesson($unit);

        $this->get('/')->assertOk()->assertSee($link, false);
    }

    private function comingSoonOnHome(): int
    {
        return substr_count((string) $this->get('/')->getContent(), __('home.coming_soon'));
    }

    private function publishedLesson(Chapter $unit): void
    {
        app(ImportLesson::class)->handle($unit, LessonKind::Lesson, 'hello', 'Hello', 1, [['type' => 'story', 'content' => ['text' => 'Hello!']]]);
        $lesson = Lesson::query()->where('chapter_id', $unit->id)->where('slug', 'hello')->firstOrFail();

        app(PublishLesson::class)->handle(User::factory()->reviewer()->create(), $lesson);
    }
}
