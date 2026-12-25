<?php

namespace App\Notifications;

use App\Support\AccountUrl;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

class ResetParentPassword extends Notification
{
    public function __construct(#[SensitiveParameter] public readonly string $token) {}

    /**
     * @return list<string>
     */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        // The address is not in the link, so it stays out of server logs.
        return (new MailMessage)
            ->subject(__('parents.mail.reset_subject'))
            ->view(['mail.action', 'mail.action-text'], [
                'intro' => __('parents.mail.reset_intro'),
                'action' => __('parents.mail.reset_action'),
                'url' => AccountUrl::to(route('password.reset', $this->token, absolute: false)),
                'outro' => __('parents.mail.reset_outro'),
            ]);
    }
}
