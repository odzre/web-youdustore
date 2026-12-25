<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        channels: __DIR__ . '/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        /**
         * ===================================================
         * 🌐 GLOBAL MIDDLEWARE (BERLAKU UNTUK SEMUA REQUEST)
         * ===================================================
         */
        $middleware->use([
            // 🔹 Izinkan Laravel membaca IP asli user (X-Forwarded-For, CF-Connecting-IP)
            \App\Http\Middleware\TrustProxies::class,

            // 🔹 Tangani CORS agar API bisa diakses dari frontend
            \Illuminate\Http\Middleware\HandleCors::class,
        ]);

        /**
         * ===================================================
         * ⚙️ MIDDLEWARE KHUSUS UNTUK ROUTE WEB
         * ===================================================
         */
        $middleware->web([
            // 🔹 Middleware client info untuk web routes
            \App\Http\Middleware\ClientInfoMiddleware::class,
        ]);

        /**
         * ===================================================
         * ⚙️ MIDDLEWARE KHUSUS UNTUK ROUTE API
         * ===================================================
         */
        $middleware->api([

            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\ApiKeyMiddleware::class,
            \App\Http\Middleware\ClientInfoMiddleware::class,
        ]);

        /**
         * ===================================================
         * 🏷️ ALIAS MIDDLEWARE
         * ===================================================
         */
        $middleware->alias([
            'jwt' => \App\Http\Middleware\JwtMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })

    /**
     * ===================================================
     * 🚀 LARAVEL 12 SCHEDULER ADA DI SINI (BUKAN DI KERNEL)
     * ===================================================
     */
    ->withSchedule(function (Schedule $schedule) {

        // Provider Sync Commands
        $schedule->command('product:fetch-digiflazz update')
            ->everyFiveMinutes()
            ->withoutOverlapping();

        $schedule->command('product:fetch-vipreseller update')
            ->everyTwoMinutes()
            ->withoutOverlapping();

        $schedule->command('product:fetch-moogold update')
            ->everyTwoMinutes()
            ->withoutOverlapping();

        $schedule->command('product:fetch-yigames update')
            ->everyTwoMinutes()
            ->withoutOverlapping();

        $schedule->command('product:fetch-bostgame update')
            ->everyTwoMinutes()
            ->withoutOverlapping();

        $schedule->command('product:fetch-tokovoucher update')
            ->everyTwoMinutes()
            ->withoutOverlapping();

        $schedule->command('product:fetch-excellstore update')
            ->everyTwoMinutes()
            ->withoutOverlapping();

        $schedule->command('product:fetch-tokofrans update')
            ->everyTwoMinutes()
            ->withoutOverlapping();

        $schedule->command('product:fetch-uniplay update')
            ->everyTwoMinutes()
            ->withoutOverlapping();

        $schedule->command('product:fetch-nvdstore update')
            ->everyTwoMinutes()
            ->withoutOverlapping();

        $schedule->command('product:fetch-mytopupku update')
            ->everyTwoMinutes()
            ->withoutOverlapping();

        $schedule->command('product:fetch-gamezone update')
            ->everyTwoMinutes()
            ->withoutOverlapping();

        $schedule->command('product:fetch-butterflyshop update')
            ->everyTwoMinutes()
            ->withoutOverlapping();

        $schedule->command('product:fetch-rezzxtools update')
            ->everyThirtyMinutes()
            ->withoutOverlapping();

        $schedule->command('order:retry-pending-rezzxtools')
            ->everyFiveMinutes()
            ->withoutOverlapping();

        // VipBestMods: /products dibatasi 10x/25 menit → jangan polling, sync tiap 30 menit
        $schedule->command('product:fetch-vipbestmods update')
            ->everyThirtyMinutes()
            ->withoutOverlapping();

        // Fluorite: sync aplikasi × durasi tiap 30 menit
        $schedule->command('product:fetch-fluorite update')
            ->everyThirtyMinutes()
            ->withoutOverlapping();

        // ORDER EXPIRED CHECK
        $schedule->command('cek:expire')
            ->everyMinute()
            ->withoutOverlapping();

        // Auto-retry order Digiflazz pending karena saldo habis (RC 44)
        $schedule->command('order:retry-pending-digiflazz')
            ->everyTwoMinutes()
            ->withoutOverlapping();
    })


    ->create();
