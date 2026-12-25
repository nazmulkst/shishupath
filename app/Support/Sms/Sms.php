<?php

namespace App\Support\Sms;

/**
 * Which driver sends SMS. With none set, sign-in by mobile number is hidden.
 */
class Sms
{
    public const DRIVERS = [
        'alpha' => AlphaSms::class,
        'array' => ArraySms::class,
        'log' => LogSms::class,
    ];

    public static function isConfigured(): bool
    {
        return array_key_exists((string) config('services.sms.driver'), self::DRIVERS);
    }

    public static function make(): SmsSender
    {
        $driver = self::DRIVERS[(string) config('services.sms.driver')] ?? null;

        if ($driver === null) {
            throw new SmsFailed('No SMS driver is set.');
        }

        return new $driver;
    }
}
