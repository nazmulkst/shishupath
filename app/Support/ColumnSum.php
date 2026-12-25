<?php

namespace App\Support;

/**
 * Lays out a sum the way it is written in a notebook, one digit per
 * column. The answer, carried digits and borrowed digits are worked out
 * here, so the picture can never show a wrong sum. LongDivision lays out ÷.
 * Sums with + and − may have decimals; the points stand in one column.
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
        $shape = in_array($op, ['+', '-'], true) ? '/^(0|[1-9]\d{0,6})(\.\d{1,2})?$/' : '/^(0|[1-9]\d{0,6})$/';
        $valid = collect($numbers)->every(fn (mixed $n): bool => is_string($n) && preg_match($shape, $n) === 1);

        $fits = $valid && match ($op) {
            '+' => count($numbers) >= 2 && count($numbers) <= 4,
            '-' => count($numbers) === 2 && (float) $numbers[0] >= (float) $numbers[1],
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
     * @return array{operator: string, notes: list<string>, rows: list<list<string>>, partials: list<list<string>>, result: list<string>, point: int|null, label: string}
     */
    public static function layout(array $sum): array
    {
        ['op' => $op, 'numbers' => $written] = $sum;

        // Work in whole hundredths or tenths (2.7 and 5 become 27 and 50),
        // and put the point back at the end.
        $places = max(array_map(fn (string $n): int => strlen(explode('.', $n)[1] ?? ''), $written));
        $numbers = array_map(function (string $n) use ($places): string {
            [$whole, $part] = [...explode('.', $n), ''];

            return $whole.str_pad($part, $places, '0');
        }, $written);
        $values = array_map(intval(...), $numbers);

        $answer = (string) match ($op) {
            '+' => array_sum($values),
            '-' => $values[0] - $values[1],
            default => $values[0] * $values[1],
        };
        $answer = str_pad($answer, $places + 1, '0', STR_PAD_LEFT);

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

        $point = $places === 0 ? null : $width - $places;
        $withPoint = fn (array $cells, string $mark): array => $point === null ? $cells : [...array_slice($cells, 0, $point), $mark, ...array_slice($cells, $point)];
        $result = $withPoint($row($answer), '.');

        return [
            'operator' => self::OPERATORS[$op],
            'notes' => $withPoint($notes, ''),
            'rows' => array_map(fn (string $number): array => $withPoint($row($number), '.'), $numbers),
            'partials' => $partials,
            'result' => $result,
            'point' => $point,
            'label' => BanglaDigits::convert(implode(' '.self::OPERATORS[$op].' ', $written).' = '.implode('', $result)),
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
