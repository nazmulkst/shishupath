<?php

namespace Tests\Feature\Public;

use App\Models\Lesson;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Without the script, a practice form posts to the lesson URL and the
 * server shows the same feedback the script would.
 */
class PracticeFallbackTest extends TestCase
{
    use RefreshDatabase;

    private const LESSON = '/class-4/math/multiplication/equal-groups';

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();

        // The practice block's position in the published lesson.
        $lesson = Lesson::query()->where('slug', 'equal-groups')->firstOrFail();
        $index = collect($lesson->publishedVersion->blocks)->search(fn (array $block): bool => $block['type'] === 'practice');
        $this->key = 'b'.$index;
    }

    public function test_a_known_wrong_number_explains_the_mistake(): void
    {
        $response = $this->answer('q0', '৮');

        $this->assertShown($response, 'q0', 'mistake-0');
        $response->assertSee('তুমি ৫ আর ৩ যোগ করেছ');
        $response->assertSee('value="৮"', false);
    }

    public function test_a_bangla_number_answer_is_right(): void
    {
        $response = $this->answer('q0', '১৫');

        $this->assertShown($response, 'q0', 'right');
        $response->assertSee('৫টি প্লেটে ৩টি করে মানে ৫ × ৩');
    }

    public function test_an_english_number_answer_is_right_too(): void
    {
        $this->assertShown($this->answer('q0', '15'), 'q0', 'right');
    }

    public function test_any_other_wrong_number_gets_the_hint(): void
    {
        $this->assertShown($this->answer('q0', '16'), 'q0', 'hint');
    }

    public function test_text_that_is_not_a_number_asks_for_a_number(): void
    {
        $this->assertShown($this->answer('q0', 'পনেরো'), 'q0', 'invalid');
    }

    public function test_a_wrong_choice_explains_why(): void
    {
        $response = $this->answer('q1', '1');

        $this->assertShown($response, 'q1', 'option-1');
        $response->assertSee('এটি যোগ: ৪ + ২ = ৬');
    }

    public function test_the_right_choice_explains_why_it_is_right(): void
    {
        $this->assertShown($this->answer('q1', '0'), 'q1', 'right');
    }

    public function test_the_solution_is_offered_after_two_wrong_tries(): void
    {
        $first = $this->answer('q0', '8');
        $this->assertSolutionHidden($first, 'q0', true);
        $this->assertStringContainsString('name="tries" value="1"', $this->form($first, 'q0'));

        $second = $this->answer('q0', '16', tries: 1);
        $this->assertSolutionHidden($second, 'q0', false);
        $second->assertSee('উত্তর: ১৫');
    }

    public function test_answers_are_checked_against_the_published_version(): void
    {
        $lesson = Lesson::query()->where('slug', 'equal-groups')->firstOrFail();
        $block = $lesson->blocks()->where('type', 'practice')->firstOrFail();
        $content = $block->content;
        $content['questions'][0]['answer'] = '99';
        $block->update(['content' => $content]);

        $this->assertShown($this->answer('q0', '15'), 'q0', 'right');
    }

    public function test_a_posted_answer_is_never_cached_and_sets_no_cookie(): void
    {
        $this->answer('q0', '15')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeaderMissing('Set-Cookie');
    }

    public function test_unknown_questions_and_long_input_are_ignored(): void
    {
        foreach ([['b0-q0', '15'], ['b99-q0', '1'], ['nonsense', '1'], [$this->key.'-q0', str_repeat('1', 21)]] as [$key, $answer]) {
            $html = (string) $this->post(self::LESSON, ['question' => $key, 'answer' => $answer, 'tries' => 0])->assertOk()->getContent();

            $this->assertSame([], $this->visibleFeedback($html), $key);
        }
    }

    public function test_the_page_without_a_post_shows_no_feedback(): void
    {
        $html = (string) $this->get(self::LESSON)->assertOk()->getContent();

        $this->assertGreaterThan(10, substr_count($html, 'data-feedback='));
        $this->assertSame([], $this->visibleFeedback($html));
    }

    private function answer(string $question, string $answer, int $tries = 0): TestResponse
    {
        return $this->post(self::LESSON, [
            'question' => $this->key.'-'.$question,
            'answer' => $answer,
            'tries' => $tries,
        ])->assertOk();
    }

    private function form(TestResponse $response, string $question): string
    {
        $html = (string) $response->getContent();
        $id = 'id="q-'.$this->key.'-'.$question.'"';
        $start = strpos($html, $id);
        $this->assertNotFalse($start, 'question form not found');

        return substr($html, $start, (int) strpos($html, '</form>', $start) - $start);
    }

    private function assertShown(TestResponse $response, string $question, string $feedback): void
    {
        $this->assertSame([$feedback], $this->visibleFeedback($this->form($response, $question)));
    }

    /**
     * The feedback boxes in the HTML that are not hidden.
     *
     * @return list<string>
     */
    private function visibleFeedback(string $html): array
    {
        preg_match_all('/data-feedback="([^"]+)"(?: data-mistake="[^"]*")?(\s+hidden)?/', $html, $matches, PREG_SET_ORDER);

        return array_values(array_map(
            fn (array $m): string => $m[1],
            array_filter($matches, fn (array $m): bool => ($m[2] ?? '') === ''),
        ));
    }

    private function assertSolutionHidden(TestResponse $response, string $question, bool $hidden): void
    {
        $this->assertSame($hidden, preg_match('/<details data-solution\s+hidden/', $this->form($response, $question)) === 1);
    }
}
