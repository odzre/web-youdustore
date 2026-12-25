<?php

namespace App\Console;

use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        \App\Console\Commands\FetchPaymentChannels::class,
        \App\Console\Commands\FetchProductVipReseller::class,
        \App\Console\Commands\FetchProductDigiflazz::class,
        \App\Console\Commands\FetchProductMoogold::class,
        \App\Console\Commands\FetchProductYigames::class,
        \App\Console\Commands\ApiAccessKeyGenerate::class,
        \App\Console\Commands\FetchProductBostGame::class,
        \App\Console\Commands\FetchProductTokovoucher::class,
        \App\Console\Commands\FetchProductExcellStore::class,
        \App\Console\Commands\UpdateExpiredPayments::class,
        \App\Console\Commands\FetchProductTokofrans::class,
        \App\Console\Commands\FetchProductUniPlay::class,
        \App\Console\Commands\FetchNvdstoreProduct::class,
        \App\Console\Commands\FetchProductGamezone::class,
        \App\Console\Commands\CheckGamezoneOrderStatus::class,
        \App\Console\Commands\CheckOdzreOrderStatus::class,
        \App\Console\Commands\RetryPendingDigiflazzOrders::class,
        \App\Console\Commands\FetchProductButterflyshop::class,
        \App\Console\Commands\CheckButterflyshopOrderStatus::class,
    ];

    protected function schedule(\Illuminate\Console\Scheduling\Schedule $schedule)
    {
        // ✅ Digiflazz: sync setiap 10 menit
        if (config('services.providers.digiflazz')) {
            $schedule->command('product:fetch-digiflazz', ['mode' => 'update'])->everyTenMinutes()->withoutOverlapping();
        }

        // ✅ Semua provider lain: sync setiap 1 menit
        if (config('services.providers.vipreseller')) {
            $schedule->command('product:fetch-vipreseller', ['mode' => 'update'])->everyMinute()->withoutOverlapping();
        }

        if (config('services.providers.moogold')) {
            $schedule->command('product:fetch-moogold', ['mode' => 'update'])->everyMinute()->withoutOverlapping();
        }

        if (config('services.providers.yigames')) {
            $schedule->command('product:fetch-yigames', ['mode' => 'update'])->everyMinute()->withoutOverlapping();
        }

        if (config('services.providers.bostgame')) {
            $schedule->command('product:fetch-bostgame', ['mode' => 'update'])->everyMinute()->withoutOverlapping();
        }

        if (config('services.providers.excellstore')) {
            $schedule->command('product:fetch-excellstore', ['mode' => 'update'])->everyMinute()->withoutOverlapping();
        }

        if (config('services.providers.tokovoucher')) {
            $schedule->command('product:fetch-tokovoucher', ['mode' => 'update'])->everyMinute()->withoutOverlapping();
        }

        if (config('services.providers.tokofrans')) {
            $schedule->command('product:fetch-tokofrans', ['mode' => 'update'])->everyMinute()->withoutOverlapping();
        }

        if (config('services.providers.uniplay')) {
            $schedule->command('product:fetch-uniplay', ['mode' => 'update'])->everyMinute()->withoutOverlapping();
        }

        if (config('services.providers.nvdstore')) {
            $schedule->command('product:fetch-nvdstore', ['mode' => 'update'])->everyMinute()->withoutOverlapping();
        }

        if (config('services.providers.gamezone')) {
            // Sync harga produk setiap 1 menit
            $schedule->command('product:fetch-gamezone', ['mode' => 'update'])->everyMinute()->withoutOverlapping();

            // Fallback check status setiap 2 menit
            $schedule->command('order:check-gamezone')->everyTwoMinutes()->withoutOverlapping();
        }

        if (config('services.providers.butterflyshop')) {
            // Sync harga produk setiap 1 menit
            $schedule->command('product:fetch-butterflyshop', ['mode' => 'update'])->everyMinute()->withoutOverlapping();

            // Fallback check status setiap 2 menit
            $schedule->command('order:check-butterflyshop')->everyTwoMinutes()->withoutOverlapping();
        }

        if (config('services.providers.rezzxtools')) {
            // Sync plan/harga RezzxTools setiap 30 menit
            $schedule->command('product:fetch-rezzxtools', ['mode' => 'update'])->everyThirtyMinutes()->withoutOverlapping();

            // Auto-retry order RezzxTools pending (saldo habis / rate limit) — idempoten via ref
            $schedule->command('order:retry-pending-rezzxtools')->everyFiveMinutes()->withoutOverlapping();
        }

        if (config('services.providers.vipbestmods')) {
            // IMPORTANT: /products dibatasi 10x / 25 menit — jangan polling.
            // Sync harga tiap 30 menit (aman & sesuai cache 5 menit di server).
            $schedule->command('product:fetch-vipbestmods', ['mode' => 'update'])->everyThirtyMinutes()->withoutOverlapping();
        }

        if (config('services.providers.fluorite')) {
            // Aplikasi Fluorite jarang berubah — sync tiap 30 menit.
            $schedule->command('product:fetch-fluorite', ['mode' => 'update'])->everyThirtyMinutes()->withoutOverlapping();
        }

        // ✅ Auto-update expired payment setiap 5 menit
        $schedule->command('payment:update-expired')->everyFiveMinutes()->withoutOverlapping();

        // ✅ Fallback polling Odzre setiap 2 menit
        $schedule->command('order:check-odzre')->everyTwoMinutes()->withoutOverlapping();

        // ✅ Auto-retry order Digiflazz yang pending karena saldo habis (RC 44)
        if (config('services.providers.digiflazz')) {
            $schedule->command('order:retry-pending-digiflazz')->everyTwoMinutes()->withoutOverlapping();
        }
    }

    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');
        require base_path('routes/console.php');
    }
}
