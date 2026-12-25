<?php

namespace App\Providers;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use App\Models\Setting;

class MailConfig
{
    public static function apply(): void
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        // ✅ pakai model (biar cast jalan)
        $settings = Setting::all()
            ->pluck('value', 'key')
            ->toArray();

        // ✅ normalize tipe data penting
        $mail = [
            'mailer' => $settings['smtp.mailer'] ?? config('mail.default', 'smtp'),
            'host' => $settings['smtp.host'] ?? config('mail.mailers.smtp.host'),

            // 💥 WAJIB INT
            'port' => isset($settings['smtp.port'])
                ? (int) $settings['smtp.port']
                : (int) config('mail.mailers.smtp.port'),

            'username' => $settings['smtp.username'] ?? config('mail.mailers.smtp.username'),
            'password' => $settings['smtp.password'] ?? config('mail.mailers.smtp.password'),
            'encryption' => $settings['smtp.encryption'] ?? config('mail.mailers.smtp.encryption'),
            'from_address' => $settings['smtp.from_address'] ?? config('mail.from.address'),
            'from_name' => $settings['smtp.from_name'] ?? config('mail.from.name'),
        ];

        // 🔒 double safety
        $mail['port'] = (int) $mail['port'];

        // apply config
        Config::set('mail.default', $mail['mailer']);

        Config::set('mail.mailers.smtp', [
            'transport' => 'smtp',
            'host' => $mail['host'],
            'port' => $mail['port'],
            'encryption' => $mail['encryption'],
            'username' => $mail['username'],
            'password' => $mail['password'],
            'timeout' => null,

            'stream' => [
                'ssl' => [
                    'allow_self_signed' => true,
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                ],
            ],
        ]);

        Config::set('mail.from.address', $mail['from_address']);
        Config::set('mail.from.name', $mail['from_name']);
    }
}
