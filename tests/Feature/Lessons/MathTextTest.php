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

    public function test_english_inside_bangla_text_is_marked_as_english(): void
    {
        $this->assertSame(
            'সকালে বলি <span lang="en">Good morning, Ms Dola!</span> আর হাসি।',
            (string) MathText::html('সকালে বলি Good morning, Ms Dola! আর হাসি।'),
        );
        $this->assertSame('<span lang="en">I&#039;m nine. It&#039;s fun.</span>', (string) MathText::html("I'm nine. It's fun."));
        $this->assertSame('<span lang="en">cm</span> আর <span lang="en">kg</span>', (string) MathText::html('cm আর kg'));
    }

    public function test_marking_english_never_breaks_escaped_html_or_fractions(): void
    {
        $this->assertSame('<span lang="en">a</span> &amp; <span lang="en">b</span> &lt;<span lang="en">i</span>&gt;', (string) MathText::html('a & b <i>'));

        $html = (string) MathText::html('ইংরেজি V অক্ষর ৩/৪');
        $this->assertStringContainsString('<span lang="en">V</span>', $html);
        $this->assertSame(1, substr_count($html, 'class="fraction" role="img"'));
    }

    public function test_a_title_in_english_only_gets_lang_en(): void
    {
        $this->assertSame('en', MathText::lang('Have a Great Day'));
        $this->assertNull(MathText::lang('Unit ১-এর কুইজ'));
        $this->assertNull(MathText::lang('গুণ'));
        $this->assertNull(MathText::lang(null));
        $this->assertSame('<h1 class="t" lang="en">Hi</h1><h1 class="t">গুণ</h1>', Blade::render('<h1 class="t"@langOf($a)>{{ $a }}</h1><h1 class="t"@langOf($b)>{{ $b }}</h1>', ['a' => 'Hi', 'b' => 'গুণ']));
    }

    public function test_each_line_of_a_story_is_its_own_paragraph(): void
    {
        $html = view('lessons.blocks.story', ['content' => ['text' => "Mitu: Hello!\nJoy: Hi, Mitu.\n"]])->render();

        $this->assertSame(2, substr_count($html, '<p>'));
        $this->assertStringContainsString('<p><span lang="en">Joy: Hi, Mitu.</span></p>', $html);
    }
}
