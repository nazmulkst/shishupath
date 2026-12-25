<?php

namespace App\Support;

use App\Enums\BlockType;
use Illuminate\Http\Request;

/**
 * What the practice forms on a page need: where to post, and, when the
 * browser posted an answer (no script running), which question it was and
 * what feedback to show. Answers are checked against the blocks given,
 * which for children is always the published version.
 */
final class PracticeState
{
    /**
     * @param  array<int, array{type: string, content: array<mixed>}>  $blocks
     * @return array{action: string, csrf: bool, key: string|null, answer: string|null, tries: int, result: array{correct: bool, show: string}|null}
     */
    public static function make(string $action, bool $csrf, array $blocks, ?Request $request = null): array
    {
        $state = ['action' => $action, 'csrf' => $csrf, 'key' => null, 'answer' => null, 'tries' => 0, 'result' => null];

        if ($request === null || ! $request->isMethod('post')) {
            return $state;
        }

        $key = $request->input('question');
        $answer = $request->input('answer');

        if (! is_string($key) || ! is_string($answer) || mb_strlen($answer) > 20
            || preg_match('/^b(\d{1,2})-q(\d{1,2})$/', $key, $match) !== 1) {
            return $state;
        }

        $block = $blocks[(int) $match[1]] ?? null;
        $question = is_array($block) && $block['type'] === BlockType::Practice->value
            ? ($block['content']['questions'][(int) $match[2]] ?? null)
            : null;
        $result = is_array($question) ? PracticeAnswer::check($question, $answer) : null;

        if ($result === null) {
            return $state;
        }

        $tries = min(20, max(0, (int) $request->input('tries')));

        if (! $result['correct'] && $result['show'] !== 'invalid') {
            $tries++;
        }

        return ['key' => $key, 'answer' => $answer, 'tries' => $tries, 'result' => $result] + $state;
    }
}
