<?php

namespace Tests\Feature\Lessons;

use App\Support\MathText;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MathTextTest extends TestCase
{
    /**
     * @return array<string, array{string, string, string}>
     */
    public static function fractions(): array
    {
        // Text, the numbers inside the drawing, the text around it.
        return [
            'simple' => ['ফল ৩/৪।', '৩|৪', 'ফল |।'],
            'english digits' => ['3/4', '3|4', '|'],
            'mixed number' => ['= ২ ৩/৪', '২|৩|৪', '= |'],
            'blank on top' => ['☐/৮ হবে', '☐|৮', '| হবে'],
            'blank below' => ['২/☐', '২|☐', '|'],
            'sum on top' => ['(৩ + ২)/৮', '৩ + ২|৮', '|'],
        ];
    }

    #[DataProvider('fractions')]
    public function test_a_fraction_is_drawn_one_number_above_the_other(string $text, string $numbers, string $around): void
    {
        $html = (string) MathText::html($text);

        $this->assertSame(1, substr_count($html, 'class="fraction"'));
        $this->assertSame(1, preg_match('~^(.*?)<span class="fraction" role="img" aria-label="[^"]+">(.*)</span></span>(.*)$~u', $html, $match));
        $this->assertSame($numbers, implode('|', preg_split('~(?:</?span[^>]*>)+~u', $match[2], -1, PREG_SPLIT_NO_EMPTY)));
        $this->assertSame($around, $match[1].'|'.$match[3]);
    }

    public function test_other_text_is_left_alone(): void
    {
        foreach (['২৫/১২/২০২৬', 'কেজি/গ্রাম', '৮ ÷ ৪ = ২', '৩.৫/৭', ''] as $text) {
            $this->assertSame($text, (string) MathText::html($text));
        }

        $this->assertSame('', (string) MathText::html(null));
    }

    public function test_html_in_a_lesson_is_escaped(): void
    {
        $html = Blade::render('@math($text)', ['text' => '<script>alert(1)</script> (<b>)/৪ ১/২']);

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertSame(1, substr_count($html, 'class="fraction"'));
    }
}
