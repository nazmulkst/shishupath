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
        'units' => ['measure'],
        'measure_sum' => ['op', 'columns', 'amounts'],
        'rectangle' => ['length', 'width', 'unit'],
        'squares' => ['rows'],
        'clocks' => ['times'],
        'calendar' => ['year', 'month', 'day'],
        'protractor' => ['angle'],
        'angles' => ['angles'],
        'lines' => ['relation'],
        'triangles' => ['by', 'triangles'],
        'shape_row' => ['shapes'],
        'sticks' => ['figure', 'figures'],
        'tally' => ['across', 'up', 'data'],
        'bar_chart' => ['across', 'up', 'data', 'scale'],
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

    public const LINES = ['perpendicular', 'crossing', 'parallel', 'not_parallel'];

    public const SHAPES = ['circle', 'square', 'triangle', 'star', 'blank'];

    /**
     * Figures made of sticks: how many each new shape needs, and how many
     * more the first one needs.
     */
    public const STICKS = ['triangles' => [3, 0], 'joined_squares' => [3, 1], 'joined_triangles' => [2, 1]];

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

        // Lists of short texts such as "৩ ৪০০" or "৩:৩০".
        foreach (['amounts', 'rows', 'times', 'triangles'] as $field) {
            if (is_array($diagram[$field] ?? null)) {
                $diagram[$field] = array_map(
                    fn (mixed $value): mixed => is_scalar($value) ? trim((string) preg_replace('/\s+/u', ' ', BanglaDigits::toEnglish((string) $value))) : $value,
                    $diagram[$field],
                );
            }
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
            'diagram.measure' => [$only('units'), 'required', 'string', 'in:'.implode(',', array_keys(Measure::RELATIONS))],
            'diagram.length' => [$only('rectangle'), 'required', 'integer', 'min:1', 'max:999', 'gte:diagram.width'],
            'diagram.width' => [$only('rectangle'), 'required', 'integer', 'min:1', 'max:999'],
            'diagram.unit' => [$only('rectangle'), 'required', 'string', 'in:cm,m'],
            'diagram.rows' => [$only('squares'), 'required', 'array', 'min:1', 'max:8'],
            'diagram.rows.*' => ['required', 'string', 'regex:/^(?=0*1)[01]{1,10}$/'],
            'diagram.times' => [$only('clocks'), 'required', 'array', 'min:1', 'max:2'],
            'diagram.times.*' => ['required', 'string', 'regex:/^([1-9]|1[0-2]):[0-5]\d$/'],
            'diagram.year' => [$only('calendar'), 'required', 'integer', 'min:1900', 'max:2100'],
            'diagram.month' => [$only('calendar'), 'required', 'integer', 'min:1', 'max:12'],
            'diagram.day' => [$only('calendar'), 'nullable', 'integer', 'min:1', 'max:31'],
            'diagram.angle' => [$only('protractor'), 'required', 'integer', 'min:5', 'max:180'],
            'diagram.angles' => [$only('angles'), 'required', 'array', 'min:1', 'max:4'],
            'diagram.angles.*' => ['required', 'integer', 'min:10', 'max:180'],
            'diagram.relation' => [$only('lines'), 'required', 'string', 'in:'.implode(',', self::LINES)],
            'diagram.by' => [$only('triangles'), 'required', 'string', 'in:sides,angles'],
            'diagram.triangles' => [$only('triangles'), 'required', 'array', 'min:1', 'max:4'],
            'diagram.shapes' => [$only('shape_row'), 'required', 'array', 'min:3', 'max:14'],
            'diagram.shapes.*' => ['required', 'string', 'in:'.implode(',', self::SHAPES)],
            'diagram.figure' => [$only('sticks'), 'required', 'string', 'in:'.implode(',', array_keys(self::STICKS))],
            'diagram.figures' => [$only('sticks'), 'required', 'integer', 'min:1', 'max:4'],
            'diagram.across' => ['exclude_unless:diagram.kind,tally,bar_chart', 'required', 'string', 'max:30'],
            'diagram.up' => ['exclude_unless:diagram.kind,tally,bar_chart', 'required', 'string', 'max:30'],
            'diagram.data' => ['exclude_unless:diagram.kind,tally,bar_chart', 'required', 'array', 'min:2', 'max:6'],
            'diagram.data.*.label' => ['required', 'string', 'max:30'],
            'diagram.data.*.value' => ['required', 'integer', 'min:0', 'max:100'],
            'diagram.scale' => [$only('bar_chart'), 'required', 'integer', 'in:1,2,5,10'],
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

        $problem = match ($diagram['kind'] ?? null) {
            'measure_sum' => Measure::problem($diagram),
            'squares' => self::squaresProblem($diagram),
            'calendar' => self::calendarProblem($diagram),
            'triangles' => self::trianglesProblem($diagram),
            'tally', 'bar_chart' => self::dataProblem($diagram),
            default => null,
        };

        if ($problem !== null) {
            return $problem;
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

    /**
     * @param  array<mixed>  $diagram
     */
    private static function squaresProblem(array $diagram): ?string
    {
        $rows = is_array($diagram['rows'] ?? null) ? array_filter($diagram['rows'], is_string(...)) : [];

        return count(array_unique(array_map(strlen(...), $rows))) > 1 ? __('admin.diagram.uneven_rows') : null;
    }

    /**
     * @param  array<mixed>  $diagram
     */
    private static function calendarProblem(array $diagram): ?string
    {
        [$year, $month, $day] = [$diagram['year'] ?? null, $diagram['month'] ?? null, $diagram['day'] ?? null];

        return is_numeric($year) && is_numeric($month) && is_numeric($day) && ! checkdate((int) $month, (int) $day, max(1, (int) $year))
            ? __('admin.diagram.no_such_date')
            : null;
    }

    /**
     * @param  array<mixed>  $diagram
     */
    private static function trianglesProblem(array $diagram): ?string
    {
        $by = is_string($diagram['by'] ?? null) ? $diagram['by'] : '';

        foreach (is_array($diagram['triangles'] ?? null) ? $diagram['triangles'] : [] as $triangle) {
            if (Triangle::parse($triangle, $by) === null) {
                return __('admin.diagram.bad_triangle');
            }
        }

        return null;
    }

    /**
     * @param  array<mixed>  $diagram
     */
    private static function dataProblem(array $diagram): ?string
    {
        $data = is_array($diagram['data'] ?? null) ? array_filter($diagram['data'], is_array(...)) : [];
        $values = array_map(fn (array $row): int => is_numeric($row['value'] ?? null) ? (int) $row['value'] : 0, $data);

        if ($data === []) {
            return null;
        }

        if (($diagram['kind'] ?? null) === 'tally') {
            return max($values) > 25 ? __('admin.diagram.tally_too_long') : null;
        }

        $scale = is_numeric($diagram['scale'] ?? null) ? max(1, (int) $diagram['scale']) : 1;

        // Whole letters with their signs, not code points: names stand side
        // by side under the bars of a 360 px phone.
        $letters = array_map(fn (array $row): int => is_string($row['label'] ?? null) ? grapheme_strlen($row['label']) ?: 0 : 0, $data);

        return match (true) {
            max($values) > 12 * $scale => __('admin.diagram.bars_too_tall'),
            max($letters) * count($data) > 36 => __('admin.diagram.labels_too_long'),
            default => null,
        };
    }

    private static function digits(mixed $value): mixed
    {
        return is_scalar($value) ? (PracticeAnswer::normalise((string) $value) ?? $value) : $value;
    }
}
