<?php

namespace App\Support\Sms;

use SensitiveParameter;

/**
 * Keeps messages in memory. For tests.
 */
class ArraySms implements SmsSender
{
    /** @var list<array{to: string, text: string}> */
    public array $sent = [];

    public function send(string $to, #[SensitiveParameter] string $text): void
    {
        $this->sent[] = ['to' => $to, 'text' => $text];
    }
}
