<?php

namespace App\Support\Sms;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use SensitiveParameter;

/**
 * Alpha SMS (Alpha Net, Bangladesh): https://sms.bd/api
 *
 * POST, so neither the key nor the code lands in a URL log. The provider
 * answers {"error": 0, ...} on success; any other error number is a refusal,
 * e.g. 405 bad key, 416 no valid number, 417 no balance.
 */
class AlphaSms implements SmsSender
{
    public function send(string $to, #[SensitiveParameter] string $text): void
    {
        $key = (string) config('services.sms.alpha.api_key');

        if ($key === '') {
            throw new SmsFailed('ALPHA_SMS_API_KEY is not set.');
        }

        $fields = [
            'api_key' => $key,
            'msg' => $text,
            // The provider wants 8801XXXXXXXXX, without the plus.
            'to' => ltrim($to, '+'),
        ];

        // Only an approved sender ID; anything else is refused (413).
        if (filled(config('services.sms.alpha.sender_id'))) {
            $fields['sender_id'] = (string) config('services.sms.alpha.sender_id');
        }

        try {
            $response = Http::asForm()->acceptJson()->timeout(10)
                ->post((string) config('services.sms.alpha.url'), $fields);
        } catch (ConnectionException) {
            throw new SmsFailed('Alpha SMS could not be reached.');
        }

        $error = $response->json('error');

        if (! $response->successful() || $error !== 0) {
            // The status and error number only: the message may repeat the number.
            throw new SmsFailed('Alpha SMS refused the message.', is_int($error) ? $error : $response->status());
        }
    }
}
