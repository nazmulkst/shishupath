<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\ExceptionInterface;

use function Illuminate\Support\defer;

/**
 * Sends account emails after the page has been answered, so a slow mail
 * server never keeps a parent waiting, and the time taken doesn't tell a
 * stranger whether an account exists.
 */
class AccountMail
{
    public static function send(Closure $send): void
    {
        defer(function () use ($send): void {
            try {
                $send();
            } catch (ExceptionInterface $e) {
                // Not the message: mail servers repeat the address in it.
                Log::error('An account email could not be sent.', ['exception' => $e::class, 'code' => $e->getCode()]);
            }
        });
    }
}
