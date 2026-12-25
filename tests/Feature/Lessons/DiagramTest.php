<?php

namespace Tests\Feature\Lessons;

use App\Enums\BlockType;
use App\Support\BanglaDigits;
use App\Support\ColumnSum;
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
            'unknown operator' => [['kind' => 'column', 'op' => '/', 'numbers' => ['6', '3']]],
            'multiplier too long' => [['kind' => 'column', 'op' => 'x', 'numbers' => ['12', '345']]],
            'too many long labels' => [['kind' => 'number_line', 'from' => 5600000, 'step' => 100, 'jumps' => 10]],
            'mark off the line' => [['kind' => 'number_line', 'from' => 0, 'step' => 10, 'jumps' => 5, 'mark' => 35]],
            'no jumps' => [['kind' => 'number_line', 'from' => 0, 'step' => 10]],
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
