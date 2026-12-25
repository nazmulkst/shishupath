<?php

namespace Tests\Feature\Lessons;

use App\Enums\BlockType;
use App\Support\BanglaDigits;
use App\Support\ColumnSum;
use App\Support\Factors;
use App\Support\LongDivision;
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
