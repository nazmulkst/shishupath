<?php

namespace Tests\Feature\Quiz;

use App\Support\QuizScore;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QuizScoreTest extends TestCase
{
    /**
     * @return array<string, array{int, int, int}>
     */
    public static function starCases(): array
    {
        return [
            'all right' => [5, 5, 3],
            'one wrong' => [4, 5, 2],
            'exactly 60%' => [3, 5, 2],
            'just under 60%' => [2, 5, 1],
            'none right still earns one' => [0, 5, 1],
            'two of three' => [2, 3, 2],
            'one of three' => [1, 3, 1],
            'nine of ten' => [9, 10, 2],
        ];
    }

    #[DataProvider('starCases')]
    public function test_stars(int $right, int $total, int $stars): void
    {
        $this->assertSame($stars, QuizScore::stars($right, $total));
    }

    public function test_bangla_and_english_digits_count_the_same(): void
    {
        foreach (['24', '২৪', ' ০২৪ '] as $given) {
            $score = QuizScore::score($this->questions(), [$given, '1']);

            $this->assertSame(2, $score['right'], $given);
            $this->assertSame('২৪', $score['results'][0]['given']);
            $this->assertNull($score['results'][0]['feedback']);
        }
    }

    public function test_wrong_answers_get_the_matching_feedback_and_the_right_answer(): void
    {
        $known = QuizScore::score($this->questions(), ['১০', '0'])['results'];

        $this->assertSame(['correct' => false, 'given' => '১০', 'answer' => '২৪', 'feedback' => 'যোগ করেছ'], $known[0]);
        $this->assertSame(['correct' => false, 'given' => 'ক', 'answer' => 'খ', 'feedback' => 'ক নয়'], $known[1]);

        $other = QuizScore::score($this->questions(), ['99', '1'])['results'];
        $this->assertSame('৪ করে গোনো', $other[0]['feedback']);
    }

    public function test_gaps_and_words_are_problems_not_wrong_answers(): void
    {
        $this->assertSame([], QuizScore::problems($this->questions(), ['5', '0']));
        $this->assertSame([0 => 'missing', 1 => 'missing'], QuizScore::problems($this->questions(), []));
        $this->assertSame([0 => 'invalid'], QuizScore::problems($this->questions(), ['চব্বিশ', '0']));
        $this->assertSame([0 => 'missing', 1 => 'missing'], QuizScore::problems($this->questions(), ['  ', '9']));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function questions(): array
    {
        return [
            [
                'kind' => 'number', 'prompt' => '৬ × ৪', 'answer' => '24', 'hint' => '৪ করে গোনো', 'explain' => 'ব্যাখ্যা',
                'mistakes' => [['value' => '10', 'feedback' => 'যোগ করেছ']],
            ],
            [
                'kind' => 'choice', 'prompt' => 'কোনটি?', 'explain' => 'ব্যাখ্যা',
                'options' => [
                    ['text' => 'ক', 'correct' => false, 'feedback' => 'ক নয়'],
                    ['text' => 'খ', 'correct' => true, 'feedback' => 'খ ঠিক'],
                ],
            ],
        ];
    }
}
