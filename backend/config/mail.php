<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mailer
    |--------------------------------------------------------------------------
    |
    | Mengontrol mailer default yang digunakan untuk semua email, kecuali jika
    | ditentukan mailer lain secara eksplisit. Nilainya bisa diatur dari .env
    | atau dari pengaturan SMTP (database).
    |
    */

    'default' => config('mail_custom.mailer', env('MAIL_MAILER', 'smtp')),

    /*
    |--------------------------------------------------------------------------
    | Mailer Configurations
    |--------------------------------------------------------------------------
    |
    | Semua konfigurasi mailer Laravel. Di sini kita arahkan agar membaca dari
    | config runtime (hasil dari setting Filament/DB) jika tersedia.
    |
    */

    'mailers' => [

        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'url' => env('MAIL_URL'),

            // ambil dari config/mail_custom.php (hasil apply dari DB)
            'host' => config('mail_custom.host', env('MAIL_HOST', '127.0.0.1')),
            'port' => (int) config('mail_custom.port', env('MAIL_PORT', 587)),
            'username' => config('mail_custom.username', env('MAIL_USERNAME')),
            'password' => config('mail_custom.password', env('MAIL_PASSWORD')),
            'encryption' => config('mail_custom.encryption', env('MAIL_ENCRYPTION', 'tls')),

            'timeout' => null,

            'stream' => [
                'ssl' => [
                    'allow_self_signed' => true,
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                ],
            ],
            'local_domain' => env(
                'MAIL_EHLO_DOMAIN',
                parse_url(env('APP_URL', 'http://localhost'), PHP_URL_HOST)
            ),
        ],

        'ses' => [
            'transport' => 'ses',
        ],

        'postmark' => [
            'transport' => 'postmark',
        ],

        'resend' => [
            'transport' => 'resend',
        ],

        'sendmail' => [
            'transport' => 'sendmail',
            'path' => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -bs -i'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        'failover' => [
            'transport' => 'failover',
            'mailers' => [
                'smtp',
                'log',
            ],
        ],

        'roundrobin' => [
            'transport' => 'roundrobin',
            'mailers' => [
                'ses',
                'postmark',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Global "From" Address
    |--------------------------------------------------------------------------
    |
    | Atur alamat email dan nama pengirim global. Nilai ini bisa juga
    | diambil dari pengaturan SMTP database (via config/mail_custom).
    |
    */

    'from' => [
        'address' => config('mail_custom.from_address', env('MAIL_FROM_ADDRESS', 'hello@example.com')),
        'name' => config('mail_custom.from_name', env('MAIL_FROM_NAME', 'Example')),
    ],
];
