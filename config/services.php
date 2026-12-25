<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Parents' "Sign in with Google". The button shows only when both are set.
    // Allowed redirect address in the Google console: APP_URL/auth/google/callback
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
    ],

    // Parents' sign-in by mobile number. Hidden until a driver is set:
    // see App\Support\Sms\Sms::DRIVERS. "log" is for your own computer.
    // daily_limit: SMS codes the whole site may send in 24 hours.
    'sms' => [
        'driver' => env('SMS_DRIVER'),
        'daily_limit' => (int) env('SMS_DAILY_LIMIT', 300),
        // SMS_DRIVER=alpha: Alpha SMS (docs/ops/parent-accounts.md).
        'alpha' => [
            'api_key' => env('ALPHA_SMS_API_KEY'),
            'sender_id' => env('ALPHA_SMS_SENDER_ID'),
            'url' => env('ALPHA_SMS_URL', 'https://api.sms.net.bd/sendsms'),
        ],
    ],

    // English lesson clips, made once on a staff computer by
    // shishupath:make-audio (docs/ops/english-audio.md). Only lesson text
    // is sent. The live site never calls this service.
    // English lesson clips, made on a staff computer (docs/ops/english-audio.md).
    'piper' => [
        'command' => env('PIPER_COMMAND', 'piper'),
        'voice' => env('PIPER_VOICE'),
        'length_scale' => (float) env('PIPER_LENGTH_SCALE', 1.15),
        'lame' => env('LAME_COMMAND', 'lame'),
    ],

];
