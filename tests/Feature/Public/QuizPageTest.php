<?php

namespace Tests\Feature\Public;

use App\Actions\Lessons\PublishLesson;
use App\Actions\Lessons\UnpublishLesson;
use App\Enums\LessonKind;
use App\Models\Chapter;
use App\Models\Lesson;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Quiz\QuizConcerns;
use Tests\TestCase;

class QuizPageTest extends TestCase
{
    use QuizConcerns;
    use RefreshDatabase;

    private const CHAPTER = '/class-4/math/multiplication';

    private const QUIZ = self::CHAPTER.'/quiz';

    private const ALL_RIGHT = ['24', '2', '6', '85', '1'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
    }

    public function test_the_page_before_sending_gives_nothing_away(): void
    {
        $response = $this->get(self::QUIZ)->assertOk();
        $this->assertHidesAnswers($response);

        $html = (string) $response->getContent();
        $this->assertSame(5, substr_count($html, 'id="q'));
        // The quiz works without a script; progress.js only keeps the result.
        $this->assertSame(0, preg_match('/<script(?![^>]*\/progress-)/', $html));
        $this->assertStringNotContainsString('name="_token"', $html);
    }

    public function test_all_right_earns_three_stars(): void
    {
        $response = $this->send(self::ALL_RIGHT)
            ->assertSee('৫টির মধ্যে ৫টি ঠিক')
            ->assertSee('৩টি তারার মধ্যে ৩টি তারা')
            ->assertSee(__('lesson.quiz.praise.3'));

        $this->assertSame(array_fill(0, 5, 'right'), $this->results($response));
    }

    public function test_a_wrong_answer_is_explained(): void
    {
        $response = $this->send(['২৪', '2', '৬', '৫৫', '1'])
            ->assertSee('৫টির মধ্যে ৪টি ঠিক')
            ->assertSee('৩টি তারার মধ্যে ২টি তারা')
            ->assertSee('তোমার উত্তর: ৫৫')
            ->assertSee('৩৫-এর ৩ দশক হাতে ছিল')
            ->assertSee('সঠিক উত্তর: ৮৫')
            ->assertSee('উত্তর ৮৫।');

        $this->assertSame(['right', 'right', 'right', 'wrong', 'right'], $this->results($response));

        foreach ($this->questions() as $question) {
            $response->assertSee($question['explain']);
        }
    }

    public function test_none_right_still_earns_a_star_and_kind_words(): void
    {
        $response = $this->send(['1', '0', '1', '1', '0'])
            ->assertSee('৫টির মধ্যে ০টি ঠিক')
            ->assertSee('৩টি তারার মধ্যে ১টি তারা')
            ->assertSee(__('lesson.quiz.praise.1'));

        $this->assertSame(array_fill(0, 5, 'wrong'), $this->results($response));
    }

    public function test_a_score_sent_by_the_browser_is_ignored(): void
    {
        $this->send(['1', '0', '1', '1', '0'], ['score' => 5, 'right' => 5, 'stars' => 3, 'correct' => [1, 1, 1, 1, 1]])
            ->assertSee('৫টির মধ্যে ০টি ঠিক');
    }

    public function test_gaps_are_marked_without_a_score_and_answers_are_kept(): void
    {
        $response = $this->send(['২৪', '2', '', 'পঁচাশি'])
            ->assertSee(__('lesson.quiz.gaps'))
            ->assertSee('value="২৪"', false)
            ->assertSee('value="পঁচাশি"', false)
            ->assertSee(__('lesson.practice.not_number'))
            ->assertDontSee('data-score', false);

        $html = (string) $response->getContent();
        $this->assertSame(2, substr_count($html, __('lesson.quiz.missing')));
        $this->assertMatchesRegularExpression('/name="answers\[1\]" value="2"[^>]*\schecked/', $html);
        $this->assertHidesAnswers($response);
    }

    public function test_strange_input_is_treated_as_unanswered(): void
    {
        foreach (['nonsense', [['a'], ['b'], 'c' => 'd'], [99 => '1'], []] as $answers) {
            $this->post(self::QUIZ, ['answers' => $answers])->assertOk()->assertDontSee('data-score', false);
        }

        $this->send([str_repeat('9', 5000), '99', '6', '85', '1'])->assertDontSee('data-score', false);
    }

    public function test_answers_are_scored_on_the_version_the_child_saw(): void
    {
        $quiz = $this->quiz();
        $old = $this->republishWithAnswer('99');

        $this->send(self::ALL_RIGHT, ['version' => (string) $old])->assertSee('৫টির মধ্যে ৫টি ঠিক');
        $this->send(self::ALL_RIGHT, ['version' => (string) ($old + 1)])->assertSee('৫টির মধ্যে ৪টি ঠিক');
        $this->assertSame($old + 1, $quiz->refresh()->publishedVersion?->version);

        // Anything else falls back to the live version.
        foreach ([null, '77', '0', 'abc', '99999999999999', ['1']] as $version) {
            $this->send(self::ALL_RIGHT, ['version' => $version])->assertSee('৫টির মধ্যে ৪টি ঠিক');
        }
    }

    public function test_a_version_number_only_reaches_this_quiz(): void
    {
        // Another chapter's quiz has a version 2; this quiz does not.
        $editor = User::factory()->editor()->create();
        $other = $this->saveQuiz($editor, Chapter::query()->where('slug', 'division')->firstOrFail());
        app(PublishLesson::class)->asSystem($other);
        app(PublishLesson::class)->asSystem($other);

        $this->send(self::ALL_RIGHT, ['version' => '2'])->assertSee('৫টির মধ্যে ৫টি ঠিক');
    }

    public function test_a_draft_edit_does_not_reach_children(): void
    {
        $block = $this->quiz()->blocks()->sole();
        $content = $block->content;
        $content['questions'][0]['answer'] = '99';
        $content['questions'][0]['prompt'] = 'খসড়া প্রশ্ন';
        $block->update(['content' => $content]);

        $this->get(self::QUIZ)->assertDontSee('খসড়া প্রশ্ন');
        $this->send(self::ALL_RIGHT)->assertSee('৫টির মধ্যে ৫টি ঠিক');
    }

    public function test_an_unpublished_quiz_is_not_found_and_not_linked(): void
    {
        app(UnpublishLesson::class)->handle(User::factory()->reviewer()->create(), $this->quiz());

        $this->get(self::QUIZ)->assertNotFound();
        $this->post(self::QUIZ, ['answers' => self::ALL_RIGHT, 'version' => '1'])->assertNotFound();
        $this->get(self::CHAPTER)->assertOk()->assertDontSee(__('public.quiz'));
        $this->get(self::CHAPTER.'/24-times-3')->assertOk()
            ->assertDontSee(__('public.quiz'))
            ->assertSee(__('public.back_to_chapter'));
    }

    public function test_the_chapter_and_its_last_lesson_link_to_the_quiz(): void
    {
        $link = 'href="'.route('quiz', [4, 'math', 'multiplication']).'"';

        $chapter = $this->get(self::CHAPTER)->assertOk()->assertSee($link, false)->assertSee('গুণের কুইজ');
        $this->assertSame(1, substr_count((string) $chapter->getContent(), 'গুণের কুইজ'), 'The quiz is listed as a lesson too.');
        $this->get(self::CHAPTER.'/24-times-3')->assertSee($link, false);
        $this->get(self::CHAPTER.'/equal-groups')->assertDontSee($link, false);
    }

    public function test_a_quiz_alone_does_not_open_a_chapter(): void
    {
        $quiz = $this->saveQuiz(User::factory()->editor()->create(), Chapter::query()->where('slug', 'division')->firstOrFail());
        app(PublishLesson::class)->asSystem($quiz);

        $this->get('/class-4/math/division')->assertNotFound();
        $this->get('/class-4/math/division/quiz')->assertNotFound();
        $this->get('/class-4/math')->assertDontSee('href="'.route('chapter', [4, 'math', 'division']).'"', false);
    }

    public function test_sending_answers_stores_nothing_and_is_never_cached(): void
    {
        $writes = [];
        DB::listen(function ($query) use (&$writes): void {
            if (preg_match('/^\s*select\b/i', $query->sql) !== 1) {
                $writes[] = $query->sql;
            }
        });

        $this->send(self::ALL_RIGHT)
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeaderMissing('Set-Cookie');

        $this->assertSame([], $writes);
    }

    /**
     * @param  array<int, string>  $answers
     * @param  array<string, mixed>  $extra
     */
    private function send(array $answers, array $extra = []): TestResponse
    {
        return $this->post(self::QUIZ, ['answers' => $answers] + $extra)->assertOk();
    }

    /**
     * @return list<string>
     */
    private function results(TestResponse $response): array
    {
        preg_match_all('/data-result="(\w+)"/', (string) $response->getContent(), $matches);

        return $matches[1];
    }

    private function assertHidesAnswers(TestResponse $response): void
    {
        $html = html_entity_decode((string) $response->getContent(), ENT_QUOTES);
        $checked = 0;

        foreach ($this->questions() as $question) {
            $secrets = [
                $question['explain'],
                $question['hint'] ?? null,
                ...array_column($question['mistakes'] ?? [], 'feedback'),
                ...array_column($question['options'] ?? [], 'feedback'),
            ];

            foreach (array_filter($secrets) as $secret) {
                $this->assertStringNotContainsString($secret, $html);
                $checked++;
            }
        }

        $this->assertGreaterThan(15, $checked);
        $this->assertDoesNotMatchRegularExpression('/data-(answer|correct|mistake|feedback|solution|result)/', $html);
        $this->assertDoesNotMatchRegularExpression('/value="(24|85)"/', $html);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function questions(): array
    {
        return $this->quiz()->publishedVersion->blocks[0]['content']['questions'];
    }

    private function quiz(): Lesson
    {
        return Lesson::query()->where('slug', LessonKind::QUIZ_SLUG)
            ->whereRelation('chapter', 'slug', 'multiplication')->firstOrFail();
    }

    /**
     * Publishes a new version with another answer to the first question and
     * returns the old version's number.
     */
    private function republishWithAnswer(string $answer): int
    {
        $quiz = $this->quiz();
        $old = (int) $quiz->publishedVersion?->version;
        $block = $quiz->blocks()->sole();
        $content = $block->content;
        $content['questions'][0]['answer'] = $answer;
        $block->update(['content' => $content]);
        app(PublishLesson::class)->asSystem($quiz);

        return $old;
    }
}
