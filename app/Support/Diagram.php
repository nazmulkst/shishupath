<?php

namespace App\Support;

use Closure;

/**
 * The pictures a "visual" block can draw. Each kind has a view in
 * resources/views/lessons/diagrams and its own fields.
 */
final class Diagram
{
    /**
     * The fields each kind keeps; fields of other kinds are dropped.
     */
    public const FIELDS = [
        'equal_groups' => ['groups', 'per_group', 'item'],
        'place_value' => ['number', 'system'],
        'column' => ['op', 'numbers'],
        'number_line' => ['from', 'step', 'jumps', 'mark'],
        'factor_pairs' => ['of'],
        'factor_tree' => ['of'],
        'fraction_bars' => ['fractions'],
        'fraction_circles' => ['fractions'],
        'decimal_line' => ['start', 'wholes', 'points'],
        'number_grid' => ['last', 'marked', 'multiples_of'],
    ];

    /**
     * Place names from the left, for up to eight digits. One digit after
     * a decimal point is the "tenth" place.
     */
    public const PLACES = [
        'local' => ['crore', 'million', 'lakh', 'ten_thousand', 'thousand', 'hundred', 'ten', 'one'],
        'international' => ['ten_million_int', 'million_int', 'hundred_thousand_int', 'ten_thousand_int', 'thousand', 'hundred', 'ten', 'one'],
    ];

    /**
     * What a number grid can mark.
     */
    public const MARKED = ['multiples', 'primes'];

    public const MAX_PAIRS_OF = 24;

    public const MAX_FRACTIONS = 4;

    /**
     * @param  array<mixed>  $diagram
     * @return array<mixed>
     */
    public static function prepare(array $diagram): array
    {
        $kind = $diagram['kind'] ?? null;

        if (! is_string($kind) || ! isset(self::FIELDS[$kind])) {
            return $diagram;
        }

        $diagram = array_intersect_key($diagram, array_flip(['kind', ...self::FIELDS[$kind]]));

        if (isset($diagram['number'])) {
            $diagram['number'] = self::digits($diagram['number']);
        }

        if (is_array($diagram['fractions'] ?? null)) {
            $diagram['fractions'] = array_map(
                fn (mixed $value): mixed => is_string($value) ? (string) preg_replace('/\s+/u', '', BanglaDigits::toEnglish($value)) : $value,
                $diagram['fractions'],
            );
        }

        if (is_array($diagram['points'] ?? null)) {
            $diagram['points'] = array_map(self::digits(...), $diagram['points']);
        }

        return $kind === 'column' ? self::prepareColumn($diagram) : $diagram;
    }

    /**
     * @param  array<mixed>  $sum
     * @return array<mixed>
     */
    public static function prepareColumn(array $sum): array
    {
        if (is_array($sum['numbers'] ?? null)) {
            $sum['numbers'] = array_map(self::digits(...), $sum['numbers']);
        }

        return $sum;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        $only = fn (string $kind): string => 'exclude_unless:diagram.kind,'.$kind;

        return [
            'diagram' => ['required', 'array', function (string $attribute, mixed $diagram, Closure $fail): void {
                $problem = is_array($diagram) ? self::problem($diagram) : null;

                if ($problem !== null) {
                    $fail($problem);
                }
            }],
            'diagram.kind' => ['required', 'string', 'in:'.implode(',', array_keys(self::FIELDS))],
            'diagram.groups' => [$only('equal_groups'), 'required', 'integer', 'min:1', 'max:12'],
            'diagram.per_group' => [$only('equal_groups'), 'required', 'integer', 'min:1', 'max:12'],
            'diagram.item' => [$only('equal_groups'), 'required', 'string'],
            'diagram.number' => [$only('place_value'), 'required', 'string', 'regex:/^([1-9]\d{0,7}|(0|[1-9]\d{0,6})\.\d)$/'],
            'diagram.system' => [$only('place_value'), 'required', 'string', 'in:'.implode(',', array_keys(self::PLACES))],
            'diagram.from' => [$only('number_line'), 'required', 'integer', 'min:0', 'max:9999999'],
            'diagram.step' => [$only('number_line'), 'required', 'integer', 'min:1', 'max:1000000'],
            'diagram.jumps' => [$only('number_line'), 'required', 'integer', 'min:2', 'max:10'],
            'diagram.mark' => [$only('number_line'), 'nullable', 'integer'],
            'diagram.fractions' => ['exclude_unless:diagram.kind,fraction_bars,fraction_circles', 'required', 'array', 'min:1', 'max:'.self::MAX_FRACTIONS],
            'diagram.fractions.*' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                if (Fraction::parse($value) === null) {
                    $fail(__('admin.diagram.bad_fraction', ['bottom' => BanglaDigits::convert(Fraction::MAX_BOTTOM), 'wholes' => BanglaDigits::convert(Fraction::MAX_WHOLES)]));
                }
            }],
            'diagram.start' => [$only('decimal_line'), 'required', 'integer', 'min:0', 'max:999'],
            'diagram.wholes' => [$only('decimal_line'), 'required', 'integer', 'min:1', 'max:4'],
            'diagram.points' => [$only('decimal_line'), 'required', 'array', 'min:1', 'max:3'],
            'diagram.points.*' => ['required', 'string', 'regex:/^\d{1,4}(\.\d)?$/'],
            // Up to 24 dots in a row, and at most a 100-square, fit a phone.
            'diagram.of' => ['exclude_unless:diagram.kind,factor_pairs,factor_tree', 'required', 'integer', 'min:2', 'max:999'],
            'diagram.last' => [$only('number_grid'), 'required', 'integer', 'in:20,30,40,50,60,70,80,90,100'],
            'diagram.marked' => [$only('number_grid'), 'required', 'string', 'in:'.implode(',', self::MARKED)],
            'diagram.multiples_of' => ['exclude_unless:diagram.marked,multiples', 'required', 'integer', 'min:2', 'max:12'],
        ];
    }

    /**
     * A rule for an optional column sum inside a worked example.
     *
     * @return list<mixed>
     */
    public static function columnRule(): array
    {
        return ['nullable', 'array', function (string $attribute, mixed $sum, Closure $fail): void {
            $problem = ColumnSum::problem($sum);

            if ($problem !== null) {
                $fail($problem);
            }
        }];
    }

    /**
     * Checks that need more than one field.
     *
     * @param  array<mixed>  $diagram
     */
    private static function problem(array $diagram): ?string
    {
        if (($diagram['kind'] ?? null) === 'column') {
            return ColumnSum::problem($diagram);
        }

        if (($diagram['kind'] ?? null) === 'decimal_line') {
            return self::decimalLineProblem($diagram);
        }

        $of = $diagram['of'] ?? null;

        if (is_numeric($of) && ($diagram['kind'] ?? null) === 'factor_pairs' && (int) $of > self::MAX_PAIRS_OF) {
            return __('admin.diagram.too_many_dots', ['max' => BanglaDigits::convert(self::MAX_PAIRS_OF)]);
        }

        if (is_numeric($of) && ($diagram['kind'] ?? null) === 'factor_tree' && Factors::isPrime((int) $of)) {
            return __('admin.diagram.prime_tree');
        }

        [$from, $step, $jumps] = [$diagram['from'] ?? null, $diagram['step'] ?? null, $diagram['jumps'] ?? null];

        if (($diagram['kind'] ?? null) !== 'number_line' || ! is_numeric($from) || ! is_numeric($step) || ! is_numeric($jumps)) {
            return null;
        }

        // Longer labels would run into each other on a 360 px phone.
        $last = (int) $from + (int) $step * (int) $jumps;

        if (strlen((string) $last) * ((int) $jumps + 1) > 56) {
            return __('admin.diagram.line_too_long');
        }

        $mark = $diagram['mark'] ?? null;

        if (is_numeric($mark) && ((int) $mark < (int) $from || (int) $mark > $last || ((int) $mark - (int) $from) % max(1, (int) $step) !== 0)) {
            return __('admin.diagram.mark_not_on_line');
        }

        return null;
    }

    /**
     * @param  array<mixed>  $diagram
     */
    private static function decimalLineProblem(array $diagram): ?string
    {
        [$start, $wholes] = [$diagram['start'] ?? null, $diagram['wholes'] ?? null];
        $points = is_array($diagram['points'] ?? null) ? array_filter($diagram['points'], is_numeric(...)) : [];

        if (! is_numeric($start) || ! is_numeric($wholes) || $points === []) {
            return null;
        }

        $points = array_map(floatval(...), $points);
        sort($points);

        if ($points[0] < (int) $start || end($points) > (int) $start + (int) $wholes) {
            return __('admin.diagram.point_not_on_line');
        }

        // Labels closer than this would overlap on a phone.
        foreach (array_slice($points, 1) as $i => $point) {
            if (($point - $points[$i]) / (int) $wholes < 0.14) {
                return __('admin.diagram.points_too_close');
            }
        }

        return null;
    }

    private static function digits(mixed $value): mixed
    {
        return is_scalar($value) ? (PracticeAnswer::normalise((string) $value) ?? $value) : $value;
    }
}
