<?php

namespace App\Support;

/**
 * Scores a whole quiz on the server. Nothing the browser says about right
 * or wrong is used, only the answers themselves, and nothing is stored.
 */
final class QuizScore
{
    public const MAX_STARS = 3;

    /**
     * Questions without a usable answer: "missing", or "invalid" when
     * something was typed that is not a number.
     *
     * @param  list<array<string, mixed>>  $questions
     * @param  array<int, string>  $answers  By question index.
     * @return array<int, string>
     */
    public static function problems(array $questions, array $answers): array
    {
        $problems = [];

        foreach ($questions as $index => $question) {
            $answer = $answers[$index] ?? '';
            $check = trim($answer) === '' ? null : PracticeAnswer::check($question, $answer);

            if ($check === null) {
                $problems[$index] = 'missing';
            } elseif ($check['show'] === 'invalid') {
                $problems[$index] = 'invalid';
            }
        }

        return $problems;
    }

    /**
     * Call only when problems() is empty.
     *
     * @param  list<array<string, mixed>>  $questions
     * @param  array<int, string>  $answers
     * @return array{right: int, total: int, stars: int, results: list<array{correct: bool, given: string, answer: string, feedback: string|null}>}
     */
    public static function score(array $questions, array $answers): array
    {
        $results = [];

        foreach ($questions as $index => $question) {
            $results[] = self::result($question, $answers[$index] ?? '');
        }

        $right = count(array_filter($results, fn (array $result): bool => $result['correct']));

        return [
            'right' => $right,
            'total' => count($questions),
            'stars' => self::stars($right, count($questions)),
            'results' => $results,
        ];
    }

    /**
     * Three stars for all right, two for at least 60%, and one for
     * finishing. There is no "fail".
     */
    public static function stars(int $right, int $total): int
    {
        return match (true) {
            $right === $total => 3,
            $right * 10 >= $total * 6 => 2,
            default => 1,
        };
    }

    /**
     * @param  array<string, mixed>  $question
     * @return array{correct: bool, given: string, answer: string, feedback: string|null}
     */
    private static function result(array $question, string $given): array
    {
        $check = PracticeAnswer::check($question, $given) ?? ['correct' => false, 'show' => 'missing'];

        if ($question['kind'] === 'choice') {
            $chosen = $question['options'][(int) $given];
            $right = array_search(true, array_column($question['options'], 'correct'), true);

            return [
                'correct' => $check['correct'],
                'given' => $chosen['text'],
                'answer' => $question['options'][$right]['text'],
                'feedback' => $chosen['feedback'],
            ];
        }

        return [
            'correct' => $check['correct'],
            'given' => BanglaDigits::convert(PracticeAnswer::normalise($given) ?? $given),
            'answer' => BanglaDigits::convert($question['answer']),
            'feedback' => match (true) {
                $check['correct'] => null,
                str_starts_with($check['show'], 'mistake-') => $question['mistakes'][(int) substr($check['show'], 8)]['feedback'],
                default => $question['hint'],
            },
        ];
    }
}
