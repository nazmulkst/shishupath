<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\AccountUrl;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class VerifyParentEmail extends Notification
{
    public const VALID_HOURS = 24;

    /**
     * @return list<string>
     */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        return (new MailMessage)
            ->subject(__('parents.mail.verify_subject'))
            ->view(['mail.action', 'mail.action-text'], [
                'intro' => __('parents.mail.verify_intro'),
                'action' => __('parents.mail.verify_action'),
                'url' => self::url($user),
                'outro' => __('parents.mail.verify_outro'),
            ]);
    }

    public static function url(User $user): string
    {
        return AccountUrl::to(URL::temporarySignedRoute(
            'verification.verify',
            now()->addHours(self::VALID_HOURS),
            ['id' => $user->id, 'hash' => self::hash($user)],
            absolute: false,
        ));
    }

    /**
     * Ties the link to the address without revealing it: links end up in
     * web server logs, and a plain hash of an email address can be guessed.
     */
    public static function hash(User $user): string
    {
        return hash_hmac('sha256', $user->email, (string) config('app.key'));
    }
}
