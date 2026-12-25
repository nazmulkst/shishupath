<?php

namespace App\Support;

/**
 * Units of measure: how they relate, and sums with two or three units
 * written in columns (3 kg 400 g − 900 g). Answers, carries and borrows
 * are worked out here, so a picture can never show a wrong sum. Unit
 * names are in lang/bn/lesson.php.
 */
final class Measure
{
    /**
     * "1 big unit = so many small units", for the table of each measure.
     */
    public const RELATIONS = [
        'length' => [['km', 1000, 'm'], ['m', 100, 'cm'], ['cm', 10, 'mm']],
        'weight' => [['kg', 1000, 'g']],
        'volume' => [['l', 10, 'dl'], ['dl', 100, 'ml'], ['l', 1000, 'ml']],
        'time' => [['year', 12, 'month'], ['week', 7, 'day'], ['day', 24, 'hour'], ['hour', 60, 'minute'], ['minute', 60, 'second']],
    ];

    /**
     * Unit columns of a sum. Each number says how many of that unit make
     * one of the unit to its left; the first has no such limit.
     */
    public const COLUMNS = [
        'km_m' => ['km' => null, 'm' => 1000],
        'm_cm' => ['m' => null, 'cm' => 100],
        'cm_mm' => ['cm' => null, 'mm' => 10],
        'kg_g' => ['kg' => null, 'g' => 1000],
        'l_ml' => ['l' => null, 'ml' => 1000],
        'hour_minute' => ['hour' => null, 'minute' => 60],
        'hour_minute_second' => ['hour' => null, 'minute' => 60, 'second' => 60],
        'year_month' => ['year' => null, 'month' => 12],
    ];

    /**
     * Why this sum cannot be drawn, or null when it can.
     *
     * @param  array<mixed>  $sum  op, columns and amounts such as "3 400".
     */
    public static function problem(array $sum): ?string
    {
        $limits = is_string($sum['columns'] ?? null) ? (self::COLUMNS[$sum['columns']] ?? null) : null;
        $amounts = is_array($sum['amounts'] ?? null) ? array_values($sum['amounts']) : [];
        $op = $sum['op'] ?? null;
        $error = __('admin.diagram.bad_amounts');

        if ($limits === null || ! in_array($op, ['+', '-'], true) || count($amounts) < 2 || count($amounts) > ($op === '+' ? 3 : 2)) {
            return $error;
        }

        foreach ($amounts as $amount) {
            if (! is_string($amount) || preg_match('/^\d{1,3}( \d{1,3})+$/', $amount) !== 1) {
                return $error;
            }

            $parts = self::parts($amount);

            if (count($parts) !== count($limits)) {
                return $error;
            }

            foreach (array_values($limits) as $i => $limit) {
                if ($limit !== null && $parts[$i] >= $limit) {
                    return $error;
                }
            }
        }

        return $op === '-' && self::parts($amounts[0]) < self::parts($amounts[1]) ? $error : null;
    }

    /**
     * @param  array{op: string, columns: string, amounts: list<string>}  $sum  One that passed problem().
     * @return array{units: list<string>, operator: string, rows: list<list<int>>, notes: list<string>, result: list<int>}
     */
    public static function layout(array $sum): array
    {
        $limits = array_values(self::COLUMNS[$sum['columns']]);
        $rows = array_map(self::parts(...), $sum['amounts']);
        $notes = array_fill(0, count($limits), '');
        $result = $rows[0];

        if ($sum['op'] === '+') {
            $carry = 0;

            for ($i = count($limits) - 1; $i >= 0; $i--) {
                $total = $carry + array_sum(array_column($rows, $i));
                $limit = $limits[$i] ?? PHP_INT_MAX;
                [$carry, $result[$i]] = [intdiv($total, $limit), $total % $limit];

                if ($carry > 0) {
                    $notes[$i - 1] = '+'.$carry;
                }
            }
        } else {
            $top = $rows[0];

            for ($i = count($limits) - 1; $i >= 0; $i--) {
                if ($top[$i] < $rows[1][$i]) {
                    $top[$i] += (int) $limits[$i];
                    $top[$i - 1]--;
                }

                $result[$i] = $top[$i] - $rows[1][$i];
                $notes[$i] = $top[$i] === $rows[0][$i] ? '' : (string) $top[$i];
            }
        }

        return [
            'units' => array_keys(self::COLUMNS[$sum['columns']]),
            'operator' => ColumnSum::OPERATORS[$sum['op']],
            'rows' => $rows,
            'notes' => array_values($notes),
            'result' => array_values($result),
        ];
    }

    /**
     * @return list<int>
     */
    private static function parts(string $amount): array
    {
        return array_map(intval(...), explode(' ', $amount));
    }
}
