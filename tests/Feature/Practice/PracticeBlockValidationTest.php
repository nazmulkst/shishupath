<?php

namespace Tests\Feature\Practice;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Lessons\Concerns;
use Tests\TestCase;

class PracticeBlockValidationTest extends TestCase
{
    use Concerns;
    use RefreshDatabase;

    public function test_a_good_block_is_saved_with_english_digits(): void
    {
        $lesson = $this->saveLesson(User::factory()->editor()->create(), blocks: [$this->block([
            $this->number(['answer' => '১,২০০', 'mistakes' => [['value' => '০১২', 'feedback' => 'কেন ভুল']]]),
            $this->choice(),
        ])]);

        $questions = $lesson->blocks()->firstOrFail()->content['questions'];
        $this->assertSame('1200', $questions[0]['answer']);
        $this->assertSame('12', $questions[0]['mistakes'][0]['value']);
        $this->assertArrayNotHasKey('options', $questions[0]);
        $this->assertTrue($questions[1]['options'][1]['correct']);
        $this->assertArrayNotHasKey('hint', $questions[1]);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function badQuestions(): array
    {
        $options = fn (bool ...$correct): array => array_map(
            fn (bool $c): array => ['text' => 'বিকল্প', 'correct' => $c, 'feedback' => 'ব্যাখ্যা'],
            $correct,
        );

        return [
            'no correct option' => [['kind' => 'choice', 'options' => $options(false, false)]],
            'two correct options' => [['kind' => 'choice', 'options' => $options(true, true, false)]],
            'one option only' => [['kind' => 'choice', 'options' => $options(true)]],
            'wrong option without feedback' => [['kind' => 'choice', 'options' => [
                ['text' => 'ক', 'correct' => true, 'feedback' => 'ঠিক'],
                ['text' => 'খ', 'correct' => false],
            ]]],
            'answer is not a number' => [['kind' => 'number', 'answer' => 'পনেরো']],
            'negative answer' => [['kind' => 'number', 'answer' => '-5']],
            'number without hint' => [['kind' => 'number', 'hint' => null]],
            'mistake equals the answer' => [['kind' => 'number', 'mistakes' => [['value' => '১৫', 'feedback' => 'x']]]],
            'mistake without feedback' => [['kind' => 'number', 'mistakes' => [['value' => '8']]]],
            'unknown kind' => [['kind' => 'essay']],
            'no explanation' => [['kind' => 'number', 'explain' => null]],
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('badQuestions')]
    public function test_a_question_that_cannot_teach_is_refused(array $changes): void
    {
        $base = ($changes['kind'] ?? null) === 'choice' ? $this->choice() : $this->number();

        $this->assertRefused([array_filter(array_merge($base, $changes), fn (mixed $v): bool => $v !== null)]);
    }

    public function test_more_than_six_questions_are_refused(): void
    {
        $this->assertRefused(array_fill(0, 7, $this->number()));
    }

    /**
     * @param  list<array<string, mixed>>  $questions
     */
    private function assertRefused(array $questions): void
    {
        try {
            $this->saveLesson(User::factory()->editor()->create(), blocks: [$this->block($questions)]);
            $this->fail('The block should be refused.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $questions
     * @return array{type: string, data: array<string, mixed>}
     */
    private function block(array $questions): array
    {
        return ['type' => 'practice', 'data' => ['questions' => $questions]];
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function number(array $changes = []): array
    {
        return array_merge([
            'kind' => 'number',
            'prompt' => '৫ × ৩ = কত?',
            'answer' => '15',
            'mistakes' => [['value' => '8', 'feedback' => 'যোগ করেছ']],
            'hint' => '৩ পাঁচবার যোগ করো।',
            'explain' => '৫ × ৩ = ১৫।',
        ], $changes);
    }

    /**
     * @return array<string, mixed>
     */
    private function choice(): array
    {
        return [
            'kind' => 'choice',
            'prompt' => 'কোনটি ৪ × ২?',
            'options' => [
                ['text' => '৪ + ২', 'correct' => false, 'feedback' => 'এটি যোগ।'],
                ['text' => '২ + ২ + ২ + ২', 'correct' => true, 'feedback' => 'ঠিক।'],
            ],
            'explain' => 'গুণ মানে বারবার যোগ।',
        ];
    }
}
