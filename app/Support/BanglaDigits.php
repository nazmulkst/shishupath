<?php

namespace App\Support;

class BanglaDigits
{
    private const DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    private const LATIN = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    /**
     * 2027 becomes ২০২৭. Other characters are kept.
     */
    public static function convert(int|string $value): string
    {
        return str_replace(self::LATIN, self::DIGITS, (string) $value);
    }

    /**
     * 1234567 becomes ১২,৩৪,৫৬৭, with commas as used in Bangladesh.
     */
    public static function grouped(string $number): string
    {
        return self::convert((string) preg_replace('/(?<=\d)(?=(?:\d\d)*\d{3}$)/', ',', $number));
    }

    /**
     * ২০২৭ becomes 2027. Other characters are kept.
     */
    public static function toEnglish(string $value): string
    {
        return str_replace(self::DIGITS, self::LATIN, $value);
    }
}
