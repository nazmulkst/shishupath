<?php

namespace App\Support\Phone;

use App\Support\BanglaDigits;

/**
 * Bangladeshi mobile numbers only. Codes are never sent abroad, which
 * stops the most common SMS fraud (sending to costly foreign numbers).
 */
class PhoneNumber
{
    /**
     * "০১৭১২-৩৪৫৬৭৮", "+880 1712 345678" and "01712345678" all become
     * "+8801712345678". Null if it is not a Bangladeshi mobile number.
     */
    public static function normalize(mixed $input): ?string
    {
        if (! is_string($input)) {
            return null;
        }

        $digits = preg_replace('/[\s\-().]/u', '', BanglaDigits::toEnglish(trim($input)));

        if (! is_string($digits) || preg_match('/^(?:\+?88)?(01[3-9]\d{8})$/', $digits, $match) !== 1) {
            return null;
        }

        return '+88'.$match[1];
    }

    /**
     * "+8801712345678" becomes "০১৭১২৩৪৫৬৭৮", as parents write it.
     */
    public static function display(string $phone): string
    {
        return BanglaDigits::convert(substr($phone, 3));
    }

    /**
     * Finds a number's codes without storing the number. Keyed, because
     * there are few enough numbers to guess a plain hash.
     */
    public static function hash(string $phone): string
    {
        return hash_hmac('sha256', 'phone|'.$phone, (string) config('app.key'));
    }
}
