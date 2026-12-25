<?php

use App\Models\Setting;

if (!function_exists('appCurrency')) {
    function appCurrency(): string
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $region = $settings['region.active_region'] ?? 'ID';

        $currencyMap = [
            'ID' => 'IDR',
            'MY' => 'MYR',
            'SG' => 'SGD',
            'US' => 'USD',
        ];

        return $currencyMap[$region] ?? 'IDR';
    }
}
