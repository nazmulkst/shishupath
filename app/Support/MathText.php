<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Lesson text as HTML, with fractions drawn one above the other as in the
 * class book. Editors type 3/4, a mixed number as 2 3/4, a blank as ☐/8
 * and a sum on top as (3 + 2)/8, in Bangla or English digits.
 */
final class MathText
{
    private const NUMBER = '[\d০-৯]+|☐';

    public static function html(?string $text): HtmlString
    {
        $number = self::NUMBER;

        return new HtmlString((string) preg_replace_callback(
            "~(?:(?<![\d০-৯.,/])(?<whole>[\d০-৯]+) )?(?<![\d০-৯.,/])(?:\((?<sum>[^()<>&]+)\)|(?<top>{$number}))/(?<bottom>{$number})(?![\d০-৯/])~u",
            self::fraction(...),
            e($text ?? ''),
        ));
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
