<?php

return [

    'google' => [
        'client_id'     => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect'      => env('GOOGLE_REDIRECT_URI', env('APP_URL', 'http://localhost') . '/reseller/auth/google/callback'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'nextauth' => [
        'secret' => env('NEXTAUTH_SECRET'),
    ],

    'odzrepay' => [
        'webhook_secret' => env('ODZREPAY_WEBHOOK_SECRET', ''),
    ],

    'providers' => [
        'digiflazzSeller'   => env('DIGIFLAZZ_SELLER', false),
        'digiflazz'   => env('PROVIDER_DIGIFLAZZ', false),
        'vipreseller' => env('PROVIDER_VIPRESELLER', false),
        'moogold'     => env('PROVIDER_MOOGOLD', false),
        'yigames'     => env('PROVIDER_YIGAMES', false),
        'bostgame'    => env('PROVIDER_BOSTGAME', false),
        'excellstore'    => env('PROVIDER_EXCELLSTORE', false),
        'tokovoucher' => env('PROVIDER_TOKOVOUCHER', false),
        'tokofrans' => env('PROVIDER_TOKOFRANS', false),
        'uniplay'   => env('PROVIDER_UNIPLAY', false),
        'nvdstore'  => env('PROVIDER_NVDSTORE', false),
        'gamezone'  => env('PROVIDER_GAMEZONE', false),
        'butterflyshop' => env('PROVIDER_BUTTERFLYSHOP', false),
        'mytopupku'     => env('PROVIDER_MYTOPUPKU', false),
        'rezzxtools'    => env('PROVIDER_REZZXTOOLS', false),
        'vipbestmods'   => env('PROVIDER_VIPBESTMODS', false),
        'fluorite'      => env('PROVIDER_FLUORITE', false),
    ],

];
