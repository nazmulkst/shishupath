<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Lesson text as HTML, with fractions drawn one above the other as in the
 * class book. Editors type 3/4, a mixed number as 2 3/4, a blank as ☐/8
 * and a sum on top as (3 + 2)/8, in Bangla or English digits.
 *
 * English words inside Bangla text are marked lang="en", so a phone reads
 * them aloud and breaks lines as English.
 */
final class MathText
{
    private const NUMBER = '[\d০-৯]+|☐';

    public static function html(?string $text): HtmlString
    {
        $number = self::NUMBER;

        $html = (string) preg_replace_callback(
            "~(?:(?<![\d০-৯.,/])(?<whole>[\d০-৯]+) )?(?<![\d০-৯.,/])(?:\((?<sum>[^()<>&]+)\)|(?<top>{$number}))/(?<bottom>{$number})(?![\d০-৯/])~u",
            self::fraction(...),
            e($text ?? ''),
        );

        return new HtmlString(self::markEnglish($html));
    }

    /**
     * "en" when the text is English only, so a title can carry lang="en".
     */
    public static function lang(?string $text): ?string
    {
        $text ??= '';

        return preg_match('/[A-Za-z]/', $text) === 1 && preg_match('/[\x{0980}-\x{09FF}]/u', $text) !== 1 ? 'en' : null;
    }

    /**
     * Wraps each run of English words, outside tags, in <span lang="en">.
     * The run may hold an escaped apostrophe or quote (I&#039;m), never the
     * letters of an entity.
     */
    private static function markEnglish(string $html): string
    {
        $parts = preg_split('/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];

        foreach ($parts as $i => $part) {
            if ($i % 2 === 0 && $part !== '') {
                $parts[$i] = (string) preg_replace(
                    "/(?<![&#A-Za-z0-9])[A-Za-z](?:[A-Za-z0-9 ,.!?:;\-–’]|&#039;|&quot;)*(?:[A-Za-z0-9.!?’]|&#039;|&quot;)|(?<![&#A-Za-z0-9])[A-Za-z]/",
                    '<span lang="en">$0</span>',
                    $part,
                );
            }
        }

        return implode('', $parts);
    }

    /**
     * @param  array<int|string, string>  $match
     */
    private static function fraction(array $match): string
    {
        $top = $match['sum'] !== '' ? $match['sum'] : $match['top'];
        $label = __($match['whole'] === '' ? 'lesson.fraction' : 'lesson.mixed_number', ['whole' => $match['whole'], 'top' => $top, 'bottom' => $match['bottom']]);

        return '<span class="fraction" role="img" aria-label="'.e($label).'">'
            .($match['whole'] === '' ? '' : '<span>'.$match['whole'].'</span>')
            .'<span class="fraction-parts"><span>'.$top.'</span><span>'.$match['bottom'].'</span></span></span>';
    }
}
