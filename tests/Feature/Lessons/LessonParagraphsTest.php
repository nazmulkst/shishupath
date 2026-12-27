<?php

namespace Tests\Feature\Lessons;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Story and explanation text becomes one paragraph per line. The split must
 * never cut a Bangla letter: অ ends in the byte 0x85, which a byte-wise \R
 * takes for a line break.
 */
class LessonParagraphsTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function blocks(): array
    {
        return ['story' => ['story'], 'explanation' => ['explanation']];
    }

    #[DataProvider('blocks')]
    public function test_bangla_letters_are_never_cut(string $type): void
    {
        $html = view("lessons.blocks.{$type}", ['content' => ['text' => "প্রতিটি অঙ্ক এক ঘর বামে সরে।\nঅনেক অজানা কথা।"]])->render();

        $this->assertStringNotContainsString("\u{FFFD}", $html);
        $this->assertTrue(mb_check_encoding($html, 'UTF-8'));
        $this->assertStringContainsString('<p>প্রতিটি অঙ্ক এক ঘর বামে সরে।</p>', $html);
        $this->assertStringContainsString('<p>অনেক অজানা কথা।</p>', $html);
        $this->assertSame(2, substr_count($html, '<p>'));
    }
}
