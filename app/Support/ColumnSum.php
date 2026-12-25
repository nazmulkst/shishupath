<?php

namespace App\Support;

/**
 * Lays out a sum the way it is written in a notebook, one digit per
 * column. The answer, carried digits and borrowed digits are worked out
 * here, so the picture can never show a wrong sum. LongDivision lays out ÷.
 */
final class ColumnSum
{
    public const OPERATORS = ['+' => '+', '-' => '−', 'x' => '×', '/' => '÷'];

    /**
     * Why this sum cannot be drawn, or null when it can.
     */
    public static function problem(mixed $sum): ?string
    {
        $op = is_array($sum) ? ($sum['op'] ?? null) : null;
        $numbers = is_array($sum) && is_array($sum['numbers'] ?? null) ? array_values($sum['numbers']) : [];
        $valid = collect($numbers)->every(fn (mixed $n): bool => is_string($n) && preg_match('/^(0|[1-9]\d{0,6})$/', $n) === 1);

        $fits = $valid && match ($op) {
            '+' => count($numbers) >= 2 && count($numbers) <= 4,
            '-' => count($numbers) === 2 && (int) $numbers[0] >= (int) $numbers[1],
            'x' => count($numbers) === 2 && strlen($numbers[0]) <= 5 && strlen($numbers[1]) <= 2,
            '/' => count($numbers) === 2 && LongDivision::fits($numbers[0], $numbers[1]),
            default => false,
        };

        return $fits ? null : __('admin.diagram.bad_column');
    }

    /**
     * Rows of digits, right-aligned to the same width ('' where empty).
     *
     * @param  array{op: string, numbers: list<string>}  $sum  One that passed problem(), not a division.
     * @return array{operator: string, notes: list<string>, rows: list<list<string>>, partials: list<list<string>>, result: list<string>, label: string}
     */
    public static function layout(array $sum): array
    {
        ['op' => $op, 'numbers' => $numbers] = $sum;
        $values = array_map(intval(...), $numbers);

        $answer = (string) match ($op) {
            '+' => array_sum($values),
            '-' => $values[0] - $values[1],
            default => $values[0] * $values[1],
        };

        $width = max(strlen($answer), ...array_map(strlen(...), $numbers));
        $row = fn (string $number): array => array_slice([...array_fill(0, $width, ''), ...str_split($number)], -$width);

        $partials = [];

        if ($op === 'x' && strlen($numbers[1]) === 2) {
            $partials = [
                $row((string) ($values[0] * ($values[1] % 10))),
                $row((string) ($values[0] * intdiv($values[1], 10) * 10)),
            ];
        }

        $notes = match (true) {
            $op === '+' => self::carries($numbers, $width),
            $op === '-' => self::borrows($numbers, $width),
            $partials === [] => self::productCarries($numbers[0], (int) $numbers[1], $width),
            default => array_fill(0, $width, ''),
        };

        return [
            'operator' => self::OPERATORS[$op],
            'notes' => $notes,
            'rows' => array_map($row, $numbers),
            'partials' => $partials,
            'result' => $row($answer),
            'label' => BanglaDigits::convert(implode(' '.self::OPERATORS[$op].' ', $numbers).' = '.$answer),
        ];
    }

    /**
     * @param  list<string>  $numbers
     * @return list<string>
     */
    private static function carries(array $numbers, int $width): array
    {
        $notes = array_fill(0, $width, '');
        $carry = 0;

        for ($place = 0; $place < $width; $place++) {
            $total = $carry + array_sum(array_map(fn (string $n): int => self::digit($n, $place), $numbers));
            $carry = intdiv($total, 10);
            self::note($notes, $width - 2 - $place, $carry);
        }

        return $notes;
    }

    /**
     * What each top digit has become after borrowing, where it changed.
     *
     * @param  list<string>  $numbers
     * @return list<string>
     */
    private static function borrows(array $numbers, int $width): array
    {
        $notes = array_fill(0, $width, '');
        $borrowed = 0;

        for ($place = 0; $place < strlen($numbers[0]); $place++) {
            $original = self::digit($numbers[0], $place);
            $now = $original - $borrowed;
            $borrowed = $now < self::digit($numbers[1], $place) ? 1 : 0;
            $now += 10 * $borrowed;

            if ($now !== $original) {
                $notes[$width - 1 - $place] = (string) $now;
            }
        }

        return array_values($notes);
    }

    /**
     * @return list<string>
     */
    private static function productCarries(string $number, int $times, int $width): array
    {
        $notes = array_fill(0, $width, '');
        $carry = 0;

        for ($place = 0; $place < strlen($number); $place++) {
            $carry = intdiv(self::digit($number, $place) * $times + $carry, 10);

            // The last carry is written straight into the answer.
            if ($place < strlen($number) - 1) {
                self::note($notes, $width - 2 - $place, $carry);
            }
        }

        return $notes;
    }

    /**
     * @param  list<string>  $notes
     */
    private static function note(array &$notes, int $column, int $carry): void
    {
        if ($carry > 0 && isset($notes[$column])) {
            $notes[$column] = (string) $carry;
        }
    }

    private static function digit(string $number, int $place): int
    {
        return (int) substr(strrev($number), $place, 1);
    }
}
