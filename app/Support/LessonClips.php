<?php

namespace App\Support;

use App\Actions\Media\StoreAudio;
use App\Enums\BlockType;

/**
 * The MP3 clips that go with a lesson file's audio lines. A line's clip
 * lives next to the lesson, in {chapter}/audio/, named after its English
 * text, so changing the words needs a new clip and the old one is never
 * reused by mistake. shishupath:make-audio makes the missing ones.
 */
final class LessonClips
{
    public const FOLDER = 'audio';

    /**
     * The clip's file name for one English line.
     */
    public static function name(string $en): string
    {
        return substr(hash('sha256', self::text($en)), 0, 16).'.mp3';
    }

    /**
     * The words that are spoken: trimmed, with single spaces.
     */
    public static function text(string $en): string
    {
        return (string) preg_replace('/\s+/u', ' ', trim($en));
    }

    public static function path(string $chapterFolder, string $en): string
    {
        return $chapterFolder.'/'.self::FOLDER.'/'.self::name($en);
    }

    /**
     * Every English line of a file's audio blocks.
     *
     * @param  list<array{type: string, content: array<mixed>}>  $blocks
     * @return list<string>
     */
    public static function lines(array $blocks): array
    {
        $lines = [];

        foreach ($blocks as $block) {
            if ($block['type'] !== BlockType::Audio->value || ! is_array($block['content']['lines'] ?? null)) {
                continue;
            }

            foreach ($block['content']['lines'] as $line) {
                if (is_array($line) && is_string($line['en'] ?? null)) {
                    $lines[] = $line['en'];
                }
            }
        }

        return $lines;
    }

    /**
     * Stores each line's clip and puts its id on the line. A line keeps an
     * id it already has. A line with no clip file stays without one, and
     * the lesson cannot be published until staff add it.
     *
     * @param  list<array{type: string, content: array<mixed>}>  $blocks
     * @return array{0: list<array{type: string, content: array<mixed>}>, 1: int} The blocks, and how many lines still have no clip.
     */
    public static function attach(string $chapterFolder, array $blocks, StoreAudio $store): array
    {
        $missing = 0;

        foreach ($blocks as $b => $block) {
            if ($block['type'] !== BlockType::Audio->value || ! is_array($block['content']['lines'] ?? null)) {
                continue;
            }

            foreach ($block['content']['lines'] as $l => $line) {
                if (! is_array($line) || isset($line['audio']) || ! is_string($line['en'] ?? null)) {
                    continue;
                }

                $path = self::path($chapterFolder, $line['en']);

                if (! is_file($path)) {
                    $missing++;

                    continue;
                }

                $blocks[$b]['content']['lines'][$l]['audio'] = $store->asSystem((string) file_get_contents($path))->id;
            }
        }

        return [$blocks, $missing];
    }
}
