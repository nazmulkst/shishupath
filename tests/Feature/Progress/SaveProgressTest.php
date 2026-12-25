<?php

namespace Tests\Feature\Progress;

use App\Actions\Lessons\PublishLesson;
use App\Models\QuizAttempt;
use App\Support\VersionQuestions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SaveProgressTest extends TestCase
{
    use ProgressConcerns;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedChapter();
        $this->withoutVite();
    }

    /**
     * The phase works when guest progress moves to the account: what a
     * phone kept without an account is sent once a parent chooses a child.
     */
    public function test_guest_progress_moves_to_the_childs_profile(): void
    {
        $parent = $this->parentWithConsent();
        $child = $this->childOf($parent);
        $done = $this->lesson('equal-groups');
        $half = $this->lesson('24-times-3');
        $halfKeys = VersionQuestions::practiceKeys($this->liveVersion($half));

        $this->actingAs($parent)
            ->sendProgress($child, [$this->lessonItem($done), $this->lessonItem($half, [$halfKeys[0]])], [$this->attemptItem(['24', '2', '6', '55', '1'])])
            ->assertOk()
            ->assertExactJson(['done' => [$done->id], 'stars' => [(string) $this->quiz()->id => 2]]);

        $this->get("/parent/children/{$child->id}/progress")->assertOk()
            ->assertSee('২ পাঠের মধ্যে ১টি শেষ')
            ->assertSee('৩টির মধ্যে ২টি তারা')
            ->assertSee('৫টির মধ্যে ৪টি ঠিক');

        // The rest of the half lesson, another day.
        $this->sendProgress($child, [$this->lessonItem($half, array_slice($halfKeys, 1))])
            ->assertJsonPath('done', [$done->id, $half->id]);
    }

    public function test_the_quiz_is_scored_on_the_server_and_answers_are_kept(): void
    {
        $parent = $this->parentWithConsent();
        $child = $this->childOf($parent);
        $item = [...$this->attemptItem(['২৪', '0', '৬', '55', '1']), 'stars' => 3, 'right' => 5, 'score' => 5];

        $this->actingAs($parent)->sendProgress($child, attempts: [$item])->assertOk();

        $attempt = $child->attempts()->sole();
        $this->assertSame([3, 5, 2], [$attempt->right_count, $attempt->question_count, $attempt->stars]);
        $this->assertSame(['24', '0', '6', '55', '1'], $attempt->answers()->pluck('answer')->all());
        $this->assertSame([true, false, true, false, true], $attempt->answers()->pluck('is_correct')->all());

        $this->get("/parent/children/{$child->id}/attempts/{$attempt->id}")->assertOk()
            ->assertSee('উত্তর দিয়েছে: ৫৫')
            ->assertSee('সঠিক উত্তর: ৮৫');
    }

    public function test_a_retry_is_never_saved_twice(): void
    {
        $parent = $this->parentWithConsent();
        $child = $this->childOf($parent);
        $item = $this->attemptItem();
        $this->actingAs($parent);

        $this->sendProgress($child, attempts: [$item, $item])->assertOk();
        $this->sendProgress($child, attempts: [[...$item, 'attempt' => Str::upper($item['attempt'])]])->assertOk();
        $this->assertSame(1, QuizAttempt::count());

        // Not even for another child: the id is the phone's, once.
        $this->sendProgress($this->childOf($parent), attempts: [$item])->assertOk();
        $this->assertSame(1, QuizAttempt::count());
        $this->assertDatabaseCount('attempt_answers', 5);
    }

    #[DataProvider('badItems')]
    public function test_bad_items_are_skipped_and_the_rest_is_saved(array $lesson, array $attempt): void
    {
        $parent = $this->parentWithConsent();
        $child = $this->childOf($parent);
        $good = $this->lesson('24-times-3');

        $this->actingAs($parent)->sendProgress($child, [$lesson + $this->lessonItem($this->lesson()), $this->lessonItem($good)], [$attempt + $this->attemptItem()])
            ->assertOk()
            ->assertJsonPath('done', [$good->id]);

        $this->assertSame(0, $child->attempts()->count());
    }

    /**
     * @return array<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function badItems(): array
    {
        return [
            'unknown version' => [['version' => 99], ['version' => 99]],
            'id as text' => [['lesson' => '1'], ['lesson' => '1']],
            'huge id' => [['lesson' => PHP_INT_MAX], ['lesson' => PHP_INT_MAX]],
            'right is not a list' => [['right' => 'all'], ['attempt' => 'not-a-uuid']],
            'gaps in the quiz' => [['right' => []], ['answers' => ['24', '', '6', '85', '1']]],
            'answers not a list' => [['right' => [['b1-q0']]], ['answers' => 'all right']],
            'too many right' => [['right' => array_fill(0, 101, 'b1-q0')], ['answers' => array_fill(0, 51, '1')]],
            'long answer' => [['right' => ['b99-q99']], ['answers' => ['24', '2', '6', str_repeat('8', 21), '1']]],
        ];
    }

    public function test_a_lesson_cannot_be_sent_as_a_quiz_or_the_other_way_round(): void
    {
        $parent = $this->parentWithConsent();
        $child = $this->childOf($parent);
        $quiz = $this->attemptItem();
        $lesson = $this->lessonItem($this->lesson());

        $this->actingAs($parent)->sendProgress($child,
            [['lesson' => $quiz['lesson'], 'version' => $quiz['version'], 'right' => []]],
            [[...$quiz, 'lesson' => $lesson['lesson'], 'version' => $lesson['version']]],
        )->assertOk()->assertExactJson(['done' => [], 'stars' => []]);
    }

    public function test_the_request_must_have_the_right_shape(): void
    {
        $parent = $this->parentWithConsent();
        $child = $this->childOf($parent);
        $this->actingAs($parent);

        $this->postJson("/parent/children/{$child->id}/progress", [])->assertUnprocessable();
        $this->postJson("/parent/children/{$child->id}/progress", ['lessons' => 'x', 'attempts' => []])->assertUnprocessable();
        $this->sendProgress($child, attempts: array_fill(0, 51, $this->attemptItem()))->assertUnprocessable();
    }

    public function test_work_on_an_old_version_counts_only_when_finished(): void
    {
        $parent = $this->parentWithConsent();
        $child = $this->childOf($parent);
        $lesson = $this->lesson();
        $old = $this->lessonItem($lesson);
        $keys = $old['right'];
        app(PublishLesson::class)->asSystem($lesson);
        $new = $this->lessonItem($lesson->refresh()->load('publishedVersion'), [$keys[0]]);
        $this->actingAs($parent);

        $this->sendProgress($child, [$new])->assertJsonPath('done', []);
        // Half of an old page doesn't replace newer work...
        $this->sendProgress($child, [[...$old, 'right' => [$keys[1] ?? $keys[0]]]])->assertJsonPath('done', []);
        $this->assertSame($this->liveVersion($lesson)->id, $child->lessonProgress()->sole()->lesson_version_id);
        // ...but finishing it on an old page counts.
        $this->sendProgress($child, [$old])->assertJsonPath('done', [$lesson->id]);
        // And once done, always done.
        $this->sendProgress($child, [[...$new, 'right' => []]])->assertJsonPath('done', [$lesson->id]);
    }

    public function test_a_wrong_phone_clock_is_not_trusted(): void
    {
        $parent = $this->parentWithConsent();
        $child = $this->childOf($parent);
        $this->actingAs($parent);
        $this->freezeTime();

        $this->sendProgress($child, attempts: [
            [...$this->attemptItem(), 'at' => now()->addYears(3)->getTimestampMs()],
            [...$this->attemptItem(), 'at' => now()->subHour()->getTimestampMs()],
        ]);

        $this->assertEquals(
            [now()->subHour()->startOfSecond(), now()->startOfSecond()],
            $child->attempts()->orderBy('finished_at')->get()->map(fn (QuizAttempt $a) => $a->finished_at->startOfSecond())->all(),
        );
    }
}
