<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * What the quiz page needs: the empty form, the form with gaps marked, or
 * the result. The answers and explanations are shown only with a result.
 */
final class QuizState
{
    private const MAX_ANSWER_LENGTH = 20;

    /**
     * @param  list<array<string, mixed>>  $questions
     * @param  int|null  $version  Sent back with the form, so a child is scored on the questions they saw.
     * @param  string|null  $back  The chapter page, linked from the result.
     * @return array{action: string, csrf: bool, version: int|null, back: string|null, answers: array<int, string>, problems: array<int, string>, score: array{right: int, total: int, stars: int, results: list<array{correct: bool, given: string, answer: string, feedback: string|null}>}|null}
     */
    public static function make(array $questions, Request $request, bool $csrf, ?int $version = null, ?string $back = null): array
    {
        $state = [
            'action' => $request->url(),
            'csrf' => $csrf,
            'version' => $version,
            'back' => $back,
            'answers' => [],
            'problems' => [],
            'score' => null,
        ];

        if (! $request->isMethod('post')) {
            return $state;
        }

        $given = $request->input('answers');
        $given = is_array($given) ? $given : [];

        foreach (array_keys($questions) as $index) {
            $answer = $given[$index] ?? null;

            if (is_string($answer)) {
                $state['answers'][$index] = mb_substr($answer, 0, self::MAX_ANSWER_LENGTH);
            }
        }

        $state['problems'] = QuizScore::problems($questions, $state['answers']);

        if ($state['problems'] === []) {
            $state['score'] = QuizScore::score($questions, $state['answers']);
        }

        return $state;
    }
}
