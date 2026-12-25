<?php

namespace App\Support\Sms;

use SensitiveParameter;

/**
 * Sends one text message. Throws SmsFailed when the provider refuses.
 * Choose the driver with SMS_DRIVER (docs/ops/parent-accounts.md).
 */
interface SmsSender
{
    /**
     * @param  string  $to  +8801XXXXXXXXX
     */
    public function send(string $to, #[SensitiveParameter] string $text): void;
}
