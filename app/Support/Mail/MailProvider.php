<?php

namespace App\Support\Mail;

use Filament\Support\Contracts\HasLabel;

/**
 * Mail services with their usual SMTP settings. Choosing one fills the
 * server, port and encryption; everything stays editable.
 */
enum MailProvider: string implements HasLabel
{
    case Brevo = 'brevo';
    case Gmail = 'gmail';
    case AmazonSes = 'ses';
    case Resend = 'resend';
    case Mailjet = 'mailjet';
    case SendPulse = 'sendpulse';
    case Zoho = 'zoho';
    case Other = 'other';

    public function getLabel(): string
    {
        return __('admin.mail.providers.'.$this->value);
    }

    /**
     * Help shown under the provider list: where to find the login and key.
     */
    public function help(): string
    {
        return __('admin.mail.provider_help.'.$this->value);
    }

    /**
     * @return array{host: ?string, port: ?int, encryption: MailEncryption, username: ?string}
     */
    public function preset(): array
    {
        return match ($this) {
            self::Brevo => ['host' => 'smtp-relay.brevo.com', 'port' => 587, 'encryption' => MailEncryption::StartTls, 'username' => null],
            self::Gmail => ['host' => 'smtp.gmail.com', 'port' => 587, 'encryption' => MailEncryption::StartTls, 'username' => null],
            self::AmazonSes => ['host' => 'email-smtp.ap-south-1.amazonaws.com', 'port' => 587, 'encryption' => MailEncryption::StartTls, 'username' => null],
            self::Resend => ['host' => 'smtp.resend.com', 'port' => 587, 'encryption' => MailEncryption::StartTls, 'username' => 'resend'],
            self::Mailjet => ['host' => 'in-v3.mailjet.com', 'port' => 587, 'encryption' => MailEncryption::StartTls, 'username' => null],
            self::SendPulse => ['host' => 'smtp-pulse.com', 'port' => 465, 'encryption' => MailEncryption::Ssl, 'username' => null],
            self::Zoho => ['host' => 'smtp.zoho.com', 'port' => 587, 'encryption' => MailEncryption::StartTls, 'username' => null],
            self::Other => ['host' => null, 'port' => 587, 'encryption' => MailEncryption::StartTls, 'username' => null],
        };
    }
}
