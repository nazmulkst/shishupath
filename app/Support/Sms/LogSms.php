<?php

namespace App\Support\Sms;

use Illuminate\Support\Facades\Log;
use SensitiveParameter;

/**
 * Writes messages to the log, so a developer can read the code. For your
 * own computer only: it writes numbers and codes, so it refuses to run in
 * production.
 */
class LogSms implements SmsSender
{
    public function send(string $to, #[SensitiveParameter] string $text): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new SmsFailed('The log SMS driver only works on a developer\'s computer.');
        }

        Log::debug('SMS (log driver, local only)', ['to' => $to, 'text' => $text]);
    }
}
