<?php

namespace App\Support\Mail;

use Filament\Support\Contracts\HasLabel;

enum MailEncryption: string implements HasLabel
{
    /** Plain connection upgraded with STARTTLS, usually port 587. TLS is required. */
    case StartTls = 'starttls';

    /** TLS from the first byte, usually port 465. */
    case Ssl = 'ssl';

    /** No encryption, only for a server on the same machine or network. */
    case None = 'none';

    public function getLabel(): string
    {
        return __('admin.mail.encryptions.'.$this->value);
    }

    /**
     * The Laravel smtp mailer options for this kind of connection.
     *
     * @return array{scheme: string, require_tls: bool, auto_tls: bool}
     */
    public function options(): array
    {
        return match ($this) {
            self::StartTls => ['scheme' => 'smtp', 'require_tls' => true, 'auto_tls' => true],
            self::Ssl => ['scheme' => 'smtps', 'require_tls' => false, 'auto_tls' => true],
            self::None => ['scheme' => 'smtp', 'require_tls' => false, 'auto_tls' => false],
        };
    }
}
