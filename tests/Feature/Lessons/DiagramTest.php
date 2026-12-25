<?php

namespace Tests\Feature\Lessons;

use App\Enums\BlockType;
use App\Support\BanglaDigits;
use App\Support\ColumnSum;
use App\Support\Diagram;
use App\Support\Factors;
use App\Support\LongDivision;
use App\Support\Measure;
use App\Support\Triangle;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DiagramTest extends TestCase
{
    /**
     * @return array<string, array{string, list<string>, string, string}>
     */
    public static function sums(): array
    {
        // Operator, numbers, the small digits on top (. for none), answer.
        return [
            'carry into every place' => ['+', ['4578', '2645'], '111.', '7223'],
            'carry of two' => ['+', ['456', '329', '187'], '12.', '972'],
            'carry into a new place' => ['+', ['95', '7'], '11.', '102'],
            'no carry' => ['+', ['12', '34'], '..', '46'],
            'borrow in every place' => ['-', ['7352', '4685'], '6|12|14|12', '2667'],
            'borrow across zeros' => ['-', ['1000', '463'], '0|9|9|10', '537'],
            'no borrow' => ['-', ['58', '23'], '..', '35'],
            'carry when multiplying' => ['x', ['24', '3'], '1.', '72'],
            'last carry goes straight into the answer' => ['x', ['99', '7'], '.6.', '693'],
            'tenths carry past the point' => ['+', ['2.7', '1.6'], '1..', '4.3'],
            'a whole number gets a zero' => ['-', ['5', '1.4'], '4||10', '3.6'],
            'zero stays before the point' => ['-', ['1.2', '0.7'], '0||12', '0.5'],
            'uneven places line up' => ['+', ['12.5', '3'], '....', '15.5'],
        ];
    }

    /**
     * @param  list<string>  $numbers
     */
    #[DataProvider('sums')]
    public function test_a_column_sum_is_worked_out(string $op, array $numbers, string $notes, string $answer): void
    {
        $sum = ColumnSum::layout(['op' => $op, 'numbers' => $numbers]);

        $this->assertSame($answer, implode('', $sum['result']));
        $this->assertSame($notes, str_contains($notes, '|')
            ? implode('|', $sum['notes'])
            : implode('', array_map(fn (string $n): string => $n === '' ? '.' : $n, $sum['notes'])));
    }

    public function test_a_two_digit_multiplier_shows_both_rows(): void
    {
        $sum = ColumnSum::layout(['op' => 'x', 'numbers' => ['34', '26']]);

        $this->assertSame(['204', '680'], array_map(fn (array $row): string => implode('', $row), $sum['partials']));
        $this->assertSame('৩৪ × ২৬ = ৮৮৪', $sum['label']);
    }

    /**
     * @return array<string, array{string, string, string, int, list<string>}>
     */
    public static function divisions(): array
    {
        // Dividend, divisor, quotient over the dividend, remainder, rows.
        return [
            'every place divides' => ['852', '4', '213', 0, ['8..', '.5.', '.4.', '.12', '.12', '..0']],
            'first digit too small' => ['1476', '6', '.246', 0, ['12..', '.27.', '.24.', '..36', '..36', '...0']],
            'zero inside the quotient' => ['618', '6', '103', 0, ['6..', '.18', '.18', '..0']],
            'zero at the end' => ['857', '42', '.20', 17, ['84.', '.17']],
            'two zeros' => ['804', '8', '100', 4, ['8..', '..4']],
            'two-digit divisor' => ['896', '28', '.32', 0, ['84.', '.56', '.56', '..0']],
            'whole dividend at once' => ['368', '46', '..8', 0, ['368', '..0']],
        ];
    }

    /**
     * @param  list<string>  $rows
     */
    #[DataProvider('divisions')]
    public function test_a_long_division_is_worked_out(string $dividend, string $divisor, string $quotient, int $remainder, array $rows): void
    {
        $sum = LongDivision::layout([$dividend, $divisor]);
        $cells = fn (array $row): string => implode('', array_map(fn (string $cell): string => $cell === '' ? '.' : $cell, $row));

        $this->assertSame($quotient, $cells($sum['quotient']));
        $this->assertSame($remainder, $sum['remainder']);
        $this->assertSame($rows, array_map($cells, array_column($sum['rows'], 'digits')));
    }

    public function test_long_division_agrees_with_php_for_many_numbers(): void
    {
        foreach ([1, 3, 7, 10, 24, 99] as $divisor) {
            for ($dividend = $divisor; $dividend <= 99999; $dividend += 97) {
                $sum = LongDivision::layout([(string) $dividend, (string) $divisor]);
                $this->assertSame([intdiv($dividend, $divisor), $dividend % $divisor], [(int) implode('', $sum['quotient']), $sum['remainder']]);
            }
        }
    }

    public function test_factors_and_primes_are_worked_out(): void
    {
        $this->assertSame([[1, 18], [2, 9], [3, 6]], Factors::pairs(18));
        $this->assertSame([[1, 16], [2, 8], [4, 4]], Factors::pairs(16));
        $this->assertSame([2, 2, 3, 5], Factors::primes(60));
        $this->assertSame([2, 3, 5, 7, 11, 13, 17, 19, 23, 29], array_values(array_filter(range(0, 30), Factors::isPrime(...))));
    }

    /**
     * @return array<string, array{string, string, list<string>, list<string>, list<int>}>
     */
    public static function measureSums(): array
    {
        // Operator, unit columns, amounts, the small numbers on top, answer.
        return [
            'grams make a kilogram' => ['+', 'kg_g', ['2 750', '1 600'], ['+1', ''], [4, 350]],
            'a kilogram is broken up' => ['-', 'kg_g', ['5 250', '1 700'], ['4', '1250'], [3, 550]],
            'no borrow' => ['-', 'm_cm', ['5 60', '2 25'], ['', ''], [3, 35]],
            'sixty makes one' => ['+', 'hour_minute_second', ['1 48 35', '2 25 40'], ['+1', '+1', ''], [4, 14, 15]],
            'borrow through zero minutes' => ['-', 'hour_minute_second', ['3 0 10', '1 20 40'], ['2', '59', '70'], [1, 39, 30]],
            'three amounts carry two' => ['+', 'cm_mm', ['1 9', '1 9', '1 9'], ['+2', ''], [5, 7]],
            'years and months' => ['-', 'year_month', ['10 3', '7 8'], ['9', '15'], [2, 7]],
        ];
    }

    /**
     * @param  list<string>  $amounts
     * @param  list<string>  $notes
     * @param  list<int>  $result
     */
    #[DataProvider('measureSums')]
    public function test_a_sum_with_units_is_worked_out(string $op, string $columns, array $amounts, array $notes, array $result): void
    {
        $sum = ['op' => $op, 'columns' => $columns, 'amounts' => $amounts];
        $this->assertNull(Measure::problem($sum));

        $layout = Measure::layout($sum);
        $this->assertSame([$notes, $result], [$layout['notes'], $layout['result']]);
    }

    public function test_time_sums_agree_with_seconds(): void
    {
        $seconds = fn (array $t): int => $t[0] * 3600 + $t[1] * 60 + $t[2];
        $text = fn (int $s): string => intdiv($s, 3600).' '.intdiv($s % 3600, 60).' '.$s % 60;

        for ($a = 0; $a < 40000; $a += 1777) {
            for ($b = 0; $b <= $a; $b += 1331) {
                foreach (['+' => $a + $b, '-' => $a - $b] as $op => $expected) {
                    $sum = Measure::layout(['op' => $op, 'columns' => 'hour_minute_second', 'amounts' => [$text($a), $text($b)]]);
                    $this->assertSame($expected, $seconds($sum['result']));
                }
            }
        }
    }

    public function test_a_triangle_is_drawn_to_scale(): void
    {
        $length = fn (array $a, array $b): float => round(hypot($a[0] - $b[0], $a[1] - $b[1]), 6);

        [$left, $right, $top] = Triangle::parse('8 5 6', 'sides')->corners;
        $this->assertSame([8.0, 5.0, 6.0], [$length($left, $right), $length($left, $top), $length($right, $top)]);

        // 90° on the left: the top is straight above it. 45° twice: equal sides.
        $right45 = Triangle::parse('90 45', 'angles');
        [$left, $right, $top] = $right45->corners;
        $this->assertEqualsWithDelta(0, $top[0], 1e-9);
        $this->assertSame($length($left, $right), $length($left, $top));
        $this->assertSame(['90', '45', '45'], $right45->labels);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function pictures(): array
    {
        return [
            'groups' => [['kind' => 'equal_groups', 'groups' => 2, 'per_group' => 3, 'item' => 'আম'], 'href="#item-mango"'],
            'places' => [['kind' => 'place_value', 'number' => '২৩৫৪১৬৮', 'system' => 'local'], 'নিযুত'],
            'international places' => [['kind' => 'place_value', 'number' => '3247580', 'system' => 'international'], 'মিলিয়ন'],
            'column' => [['kind' => 'column', 'op' => '+', 'numbers' => ['৪৭', '35']], 'aria-label="৪৭ + ৩৫ = ৮২"'],
            'line' => [['kind' => 'number_line', 'from' => 56000, 'step' => 100, 'jumps' => 4, 'mark' => 56300], '৫৬,৩০০'],
            'division' => [['kind' => 'column', 'op' => '/', 'numbers' => ['৮৯৭', '28']], 'aria-label="৮৯৭ ÷ ২৮, ভাগফল ৩২, ভাগশেষ ১"'],
            'factor pairs' => [['kind' => 'factor_pairs', 'of' => 18], '৩ × ৬'],
            'factor tree' => [['kind' => 'factor_tree', 'of' => 60], '>১৫</text>'],
            'multiples' => [['kind' => 'number_grid', 'last' => 60, 'marked' => 'multiples', 'multiples_of' => 6], 'font-bold text-white">৫৪<'],
            'primes' => [['kind' => 'number_grid', 'last' => 50, 'marked' => 'primes'], 'font-bold text-white">৪৭<'],
            'decimal places' => [['kind' => 'place_value', 'number' => '২৪.৬', 'system' => 'local'], 'দশমাংশ'],
            'decimal column' => [['kind' => 'column', 'op' => '-', 'numbers' => ['৫', '1.4']], 'aria-label="৫ − ১.৪ = ৩.৬"'],
            'fraction bars' => [['kind' => 'fraction_bars', 'fractions' => ['২/৩', '4/6']], '<span>৪</span><span>৬</span>'],
            'fraction circles' => [['kind' => 'fraction_circles', 'fractions' => ['5/4']], '<span>৫</span><span>৪</span>'],
            'decimal line' => [['kind' => 'decimal_line', 'start' => 2, 'wholes' => 2, 'points' => ['২.৮', '3.1']], '৩.১'],
            'units' => [['kind' => 'units', 'measure' => 'length'], '১০০০ মি<'],
            'sum with units' => [['kind' => 'measure_sum', 'op' => '-', 'columns' => 'kg_g', 'amounts' => ['৫  ২৫০', '1 700']], '>৫৫০</td>'],
            'rectangle' => [['kind' => 'rectangle', 'length' => 9, 'width' => 5, 'unit' => 'cm'], '৯ সেমি'],
            'squares' => [['kind' => 'squares', 'rows' => ['১১০', '011']], 'fill="#fbbf24"'],
            // Half past three: the hour hand is halfway between 3 and 4.
            'clock' => [['kind' => 'clocks', 'times' => ['৩:৩০']], 'M60 60L82.2 66"'],
            // 1 April 2027 is a Thursday, so four empty cells come first.
            'calendar' => [['kind' => 'calendar', 'year' => 2027, 'month' => 4, 'day' => 14], 'এপ্রিল ২০২৭'],
            'protractor' => [['kind' => 'protractor', 'angle' => 70], '>৭০°</text>'],
            'angles' => [['kind' => 'angles', 'angles' => [40, 90, 180]], '>১৮০°</text>'],
            'lines' => [['kind' => 'lines', 'relation' => 'perpendicular'], 'M120'],
            'triangles by sides' => [['kind' => 'triangles', 'by' => 'sides', 'triangles' => ['৭ ৫ ৪']], '>৭</text>'],
            'triangles by angles' => [['kind' => 'triangles', 'by' => 'angles', 'triangles' => ['60 70']], '>৫০°</text>'],
            'row of shapes' => [['kind' => 'shape_row', 'shapes' => ['circle', 'star', 'blank']], '>?</text>'],
            'sticks' => [['kind' => 'sticks', 'figure' => 'joined_squares', 'figures' => 4], '১৩'],
            'tally' => [['kind' => 'tally', 'across' => 'নাম', 'up' => 'সংখ্যা', 'data' => [['label' => 'কাক', 'value' => 7], ['label' => 'বক', 'value' => 5]]], '>১২</td>'],
            'bar graph' => [['kind' => 'bar_chart', 'across' => 'নাম', 'up' => 'সংখ্যা', 'scale' => 2, 'data' => [['label' => 'কাক', 'value' => 7], ['label' => 'বক', 'value' => 0]]], 'কাক ৭, বক ০"'],
        ];
    }

    /**
     * @param  array<string, mixed>  $diagram
     */
    #[DataProvider('pictures')]
    public function test_each_picture_is_drawn_with_a_description(array $diagram, string $expected): void
    {
        $content = BlockType::Visual->prepare(['caption' => 'ছবির কথা', 'diagram' => $diagram + ['left_over' => 'x']]);
        $this->assertArrayNotHasKey('left_over', $content['diagram']);
        $this->assertTrue(Validator::make($content, BlockType::Visual->rules())->passes());

        $html = view('lessons.blocks.visual', ['content' => $content])->render();
        $this->assertStringContainsString($expected, $html);
        $this->assertStringContainsString('aria-label="', $html);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function badPictures(): array
    {
        return [
            'unknown kind' => [['kind' => 'pie']],
            'nine digits' => [['kind' => 'place_value', 'number' => '123456789', 'system' => 'local']],
            'not a number' => [['kind' => 'place_value', 'number' => 'বারো', 'system' => 'local']],
            'answer below zero' => [['kind' => 'column', 'op' => '-', 'numbers' => ['3', '5']]],
            'one number' => [['kind' => 'column', 'op' => '+', 'numbers' => ['3']]],
            'unknown operator' => [['kind' => 'column', 'op' => '%', 'numbers' => ['6', '3']]],
            'divide by zero' => [['kind' => 'column', 'op' => '/', 'numbers' => ['6', '0']]],
            'divisor bigger than dividend' => [['kind' => 'column', 'op' => '/', 'numbers' => ['3', '6']]],
            'dividend too long' => [['kind' => 'column', 'op' => '/', 'numbers' => ['123456', '6']]],
            'too many dots' => [['kind' => 'factor_pairs', 'of' => 25]],
            'tree of a prime' => [['kind' => 'factor_tree', 'of' => 13]],
            'grid that ends mid-row' => [['kind' => 'number_grid', 'last' => 55, 'marked' => 'primes']],
            'grid without a number to mark' => [['kind' => 'number_grid', 'last' => 50, 'marked' => 'multiples']],
            'multiplier too long' => [['kind' => 'column', 'op' => 'x', 'numbers' => ['12', '345']]],
            'too many long labels' => [['kind' => 'number_line', 'from' => 5600000, 'step' => 100, 'jumps' => 10]],
            'mark off the line' => [['kind' => 'number_line', 'from' => 0, 'step' => 10, 'jumps' => 5, 'mark' => 35]],
            'no jumps' => [['kind' => 'number_line', 'from' => 0, 'step' => 10]],
            'two decimal digits in a place table' => [['kind' => 'place_value', 'number' => '2.46', 'system' => 'local']],
            'decimals when multiplying' => [['kind' => 'column', 'op' => 'x', 'numbers' => ['1.2', '3']]],
            'decimal answer below zero' => [['kind' => 'column', 'op' => '-', 'numbers' => ['1.2', '1.3']]],
            'fraction over zero' => [['kind' => 'fraction_bars', 'fractions' => ['1/0']]],
            'too many parts' => [['kind' => 'fraction_bars', 'fractions' => ['1/13']]],
            'too many whole circles' => [['kind' => 'fraction_circles', 'fractions' => ['13/4']]],
            'too many fractions' => [['kind' => 'fraction_bars', 'fractions' => ['1/2', '1/3', '1/4', '1/5', '1/6']]],
            'no fractions' => [['kind' => 'fraction_bars', 'fractions' => []]],
            'point off the line' => [['kind' => 'decimal_line', 'start' => 2, 'wholes' => 1, 'points' => ['3.1']]],
            'points too close' => [['kind' => 'decimal_line', 'start' => 2, 'wholes' => 2, 'points' => ['2.8', '2.9']]],
            'unknown measure' => [['kind' => 'units', 'measure' => 'money']],
            'sixty minutes' => [['kind' => 'measure_sum', 'op' => '+', 'columns' => 'hour_minute', 'amounts' => ['1 60', '1 10']]],
            'a unit missing' => [['kind' => 'measure_sum', 'op' => '+', 'columns' => 'hour_minute_second', 'amounts' => ['1 20', '1 10']]],
            'measure below zero' => [['kind' => 'measure_sum', 'op' => '-', 'columns' => 'kg_g', 'amounts' => ['1 200', '1 300']]],
            'measures multiplied' => [['kind' => 'measure_sum', 'op' => 'x', 'columns' => 'kg_g', 'amounts' => ['1 200', '1 300']]],
            'wider than long' => [['kind' => 'rectangle', 'length' => 5, 'width' => 9, 'unit' => 'cm']],
            'uneven rows' => [['kind' => 'squares', 'rows' => ['110', '11']]],
            'empty row' => [['kind' => 'squares', 'rows' => ['000']]],
            'no such time' => [['kind' => 'clocks', 'times' => ['13:00']]],
            'no such date' => [['kind' => 'calendar', 'year' => 2027, 'month' => 2, 'day' => 29]],
            'more than a straight angle' => [['kind' => 'protractor', 'angle' => 181]],
            'too many angles' => [['kind' => 'angles', 'angles' => [10, 20, 30, 40, 50]]],
            'unknown lines' => [['kind' => 'lines', 'relation' => 'curved']],
            'sides that never meet' => [['kind' => 'triangles', 'by' => 'sides', 'triangles' => ['9 4 5']]],
            'angles past 180' => [['kind' => 'triangles', 'by' => 'angles', 'triangles' => ['90 90']]],
            'two sides only' => [['kind' => 'triangles', 'by' => 'sides', 'triangles' => ['9 4']]],
            'unknown shape' => [['kind' => 'shape_row', 'shapes' => ['circle', 'heart', 'star']]],
            'too many figures' => [['kind' => 'sticks', 'figure' => 'triangles', 'figures' => 9]],
            'tally too long' => [['kind' => 'tally', 'across' => 'x', 'up' => 'x', 'data' => [['label' => 'x', 'value' => 26], ['label' => 'y', 'value' => 1]]]],
            'bar too tall' => [['kind' => 'bar_chart', 'across' => 'x', 'up' => 'x', 'scale' => 1, 'data' => [['label' => 'x', 'value' => 13], ['label' => 'y', 'value' => 1]]]],
            'names run together' => [['kind' => 'bar_chart', 'across' => 'x', 'up' => 'x', 'scale' => 1, 'data' => [['label' => 'বৈজ্ঞানিক কল্পকাহিনি আর ভ্রমণ', 'value' => 3], ['label' => 'z', 'value' => 2], ['label' => 'y', 'value' => 1]]]],
            'hundredths on the line' => [['kind' => 'decimal_line', 'start' => 2, 'wholes' => 1, 'points' => ['2.85']]],
        ];
    }

    /**
     * @param  array<string, mixed>  $diagram
     */
    #[DataProvider('badPictures')]
    public function test_a_picture_that_cannot_be_drawn_is_refused(array $diagram): void
    {
        $content = BlockType::Visual->prepare(['caption' => 'ছবি', 'diagram' => $diagram]);

        $this->assertTrue(Validator::make($content, BlockType::Visual->rules())->fails());
    }

    public function test_every_picture_kind_is_tested_and_named_in_the_editor(): void
    {
        $kinds = array_keys(Diagram::FIELDS);

        $this->assertEqualsCanonicalizing($kinds, array_values(array_unique(array_column(array_column(self::pictures(), 0), 'kind'))));
        $this->assertSame([], array_diff($kinds, array_keys(__('admin.blocks.diagram_kinds'))));
    }

    public function test_a_worked_example_may_show_a_column_sum(): void
    {
        $steps = ['problem' => 'x', 'steps' => [['text' => 'x']], 'answer' => 'x'];

        $good = BlockType::Steps->prepare($steps + ['column' => ['op' => '-', 'numbers' => ['৫২', '27']]]);
        $this->assertTrue(Validator::make($good, BlockType::Steps->rules())->passes());
        $this->assertStringContainsString('৫২ − ২৭ = ২৫', view('lessons.blocks.steps', ['content' => $good])->render());

        $bad = BlockType::Steps->prepare($steps + ['column' => ['op' => '-', 'numbers' => ['27', '52']]]);
        $this->assertTrue(Validator::make($bad, BlockType::Steps->rules())->fails());

        // The editor sends an empty group when no sum is wanted.
        $this->assertSame($steps, BlockType::Steps->prepare($steps + ['column' => ['numbers' => []]]));
    }

    public function test_commas_follow_the_bangladeshi_way(): void
    {
        foreach (['7' => '৭', '999' => '৯৯৯', '1000' => '১,০০০', '56300' => '৫৬,৩০০', '1234567' => '১২,৩৪,৫৬৭', '12345678' => '১,২৩,৪৫,৬৭৮'] as $number => $expected) {
            $this->assertSame($expected, BanglaDigits::grouped((string) $number));
        }
    }
}
