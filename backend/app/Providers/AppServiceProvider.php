<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use App\Providers\MailConfig;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Tidak ada binding khusus
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /**
         * ============================================================
         * FIX MYSQL INDEX LENGTH (utf8mb4)
         * ============================================================
         */
        Schema::defaultStringLength(191);

        /**
         * ============================================================
         * MAIL CONFIG DINAMIS
         * ============================================================
         */
        try {
            MailConfig::apply();
        } catch (\Throwable $e) {
            // Jangan sampai mail config bikin app down
            Log::warning('MailConfig tidak bisa diterapkan: ' . $e->getMessage());
        }
    }
}
