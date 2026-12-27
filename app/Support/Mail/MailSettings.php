<?php

namespace App\Support\Mail;

use App\Models\MailSetting;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Mail;

/**
 * Puts the mail server saved in the admin panel into the mail config. It
 * runs when the mail manager is first needed, so pages that send no email
 * never read the table. With no saved server the .env settings stay.
 */
class MailSettings
{
    public static function apply(): void
    {
        // The .env mail config is kept beside it, so a removed server falls back to it.
        $env = config('mail.env_copy');

        if (! is_array($env)) {
            $env = ['default' => config('mail.default'), 'smtp' => config('mail.mailers.smtp'), 'from' => config('mail.from')];
            config(['mail.env_copy' => $env]);
        }

        config(['mail.default' => $env['default'], 'mail.mailers.smtp' => $env['smtp'], 'mail.from' => $env['from']]);

        try {
            $setting = MailSetting::current();
        } catch (QueryException) {
            return; // The table is not there yet, as before the first migrate.
        }

        if (! $setting->isActive()) {
            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => array_merge(config('mail.mailers.smtp', []), $setting->encryption->options(), [
                'transport' => 'smtp',
                'url' => null,
                'host' => $setting->host,
                'port' => $setting->port,
                'username' => $setting->username,
                'password' => $setting->password,
                'timeout' => 15,
            ]),
        ]);

        if (filled($setting->from_address)) {
            config(['mail.from.address' => $setting->from_address]);
        }

        if (filled($setting->from_name)) {
            config(['mail.from.name' => $setting->from_name]);
        }
    }

    /**
     * Applies the saved settings again in this request, after a change.
     */
    public static function refresh(): void
    {
        self::apply();

        // Mailers made earlier in this request still hold the old server.
        if (app()->resolved('mail.manager')) {
            Mail::forgetMailers();
        }
    }
}
