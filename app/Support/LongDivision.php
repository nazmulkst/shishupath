<?php

namespace App\Support;

/**
 * Lays out a long division as the Class 4 book writes it: the quotient
 * above the dividend, each digit over the place it belongs to, with each
 * product and what is left below.
 */
final class LongDivision
{
    /**
     * Whether it can be drawn on a 360 px phone.
     */
    public static function fits(string $dividend, string $divisor): bool
    {
        return strlen($dividend) <= 5 && strlen($divisor) <= 2 && (int) $divisor > 0 && (int) $dividend >= (int) $divisor;
    }

    /**
     * Each row holds one cell per digit of the dividend ('' where empty).
     * A product row is subtracted, so the row after it has a line on top.
     *
     * @param  list<string>  $numbers  Dividend and divisor that passed fits().
     * @return array{dividend: list<string>, divisor: string, quotient: list<string>, remainder: int, rows: list<array{digits: list<string>, product: bool}>, label: string}
     */
    public static function layout(array $numbers): array
    {
        [$dividend, $divisor] = [$numbers[0], (int) $numbers[1]];
        $width = strlen($dividend);

        $row = fn (int $value, int $end, bool $product): array => [
            'digits' => array_pad(array_slice([...array_fill(0, $width, ''), ...str_split((string) $value)], -($end + 1)), $width, ''),
            'product' => $product,
        ];

        $rows = [];
        $quotient = '';
        $left = 0;

        foreach (str_split($dividend) as $place => $digit) {
            $left = $left * 10 + (int) $digit;
            $times = intdiv($left, $divisor);

            // Nothing is written until the first part is big enough. After
            // that a 0 goes into the quotient and the next digit comes down.
            if ($times === 0) {
                $quotient .= $quotient === '' ? '' : '0';

                continue;
            }

            if ($quotient !== '') {
                $rows[] = $row($left, $place, false);
            }

            $rows[] = $row($times * $divisor, $place, true);
            $quotient .= $times;
            $left -= $times * $divisor;
        }

        $rows[] = $row($left, $width - 1, false);

        return [
            'dividend' => str_split($dividend),
            'divisor' => (string) $divisor,
            'quotient' => array_slice([...array_fill(0, $width, ''), ...str_split($quotient)], -$width),
            'remainder' => $left,
            'rows' => $rows,
            'label' => BanglaDigits::convert(__('lesson.division_label', [
                'dividend' => $dividend, 'divisor' => $divisor, 'quotient' => $quotient, 'remainder' => $left,
            ])),
        ];
    }
}
