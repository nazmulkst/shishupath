<?php

namespace App\Support;

/**
 * Checks a child's practice answer. resources/js/practice.js does exactly
 * the same in the browser; tests/fixtures/practice-cases.json keeps the two
 * in step.
 *
 * The result names the feedback to show: "right", "option-N" (a wrong
 * choice), "mistake-N" (a known wrong number), "hint" (any other wrong
 * number) or "invalid" (not a number at all).
 */
final class PracticeAnswer
{
    /**
     * A typed number in canonical English digits ("০১২" -> "12",
     * "১,২০০" -> "1200", "2.50" -> "2.5"), or null if it is not a number.
     */
    public static function normalise(string $value): ?string
    {
        $value = BanglaDigits::toEnglish($value);
        $value = (string) preg_replace('/[\s,]+/u', '', $value);

        if (preg_match('/^(\d+)(?:\.(\d+))?$/', $value, $match) !== 1) {
            return null;
        }

        $whole = ltrim($match[1], '0') ?: '0';
        $fraction = rtrim($match[2] ?? '', '0');

        return $fraction === '' ? $whole : $whole.'.'.$fraction;
    }

    /**
     * @param  array<string, mixed>  $question  One question of a practice block.
     * @return array{correct: bool, show: string}|null Null when the answer cannot belong to this question.
     */
    public static function check(array $question, string $given): ?array
    {
        return match ($question['kind'] ?? null) {
            'choice' => self::checkChoice($question, $given),
            'number' => self::checkNumber($question, $given),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $question
     * @return array{correct: bool, show: string}|null
     */
    private static function checkChoice(array $question, string $given): ?array
    {
        $options = is_array($question['options'] ?? null) ? array_values($question['options']) : [];

        if (preg_match('/^\d{1,2}$/', $given) !== 1 || ! isset($options[(int) $given])) {
            return null;
        }

        $option = $options[(int) $given];

        return ($option['correct'] ?? false) === true
            ? ['correct' => true, 'show' => 'right']
            : ['correct' => false, 'show' => 'option-'.(int) $given];
    }

    /**
     * @param  array<string, mixed>  $question
     * @return array{correct: bool, show: string}
     */
    private static function checkNumber(array $question, string $given): array
    {
        $value = self::normalise($given);

        if ($value === null) {
            return ['correct' => false, 'show' => 'invalid'];
        }

        if ($value === self::normalise((string) ($question['answer'] ?? ''))) {
            return ['correct' => true, 'show' => 'right'];
        }

        foreach (array_values(is_array($question['mistakes'] ?? null) ? $question['mistakes'] : []) as $index => $mistake) {
            if (is_array($mistake) && $value === self::normalise((string) ($mistake['value'] ?? ''))) {
                return ['correct' => false, 'show' => 'mistake-'.$index];
            }
        }

        return ['correct' => false, 'show' => 'hint'];
    }
}
