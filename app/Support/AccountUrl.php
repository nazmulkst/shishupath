<?php

namespace App\Support;

/**
 * Addresses that leave the site (in emails, or given to Google). Built from
 * config('app.url'), never from the request's Host header, which a stranger
 * could set to have a sign-in link point at their own site.
 */
class AccountUrl
{
    public static function to(string $path): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }
}
