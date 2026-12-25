<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Services\DigiflazzService;
use Illuminate\Support\Facades\Log;

class RetryPendingDigiflazzOrders extends Command
{
    protected $signature = 'order:retry-pending-digiflazz';

    protected $description = 'Retry order Digiflazz yang pending karena saldo habis (RC 44)';

    public function handle(): void
    {
        // Ambil order yang pending karena saldo habis (max 24 jam terakhir)
        $pendingOrders = Order::where('buy_status', 'Pending')
            ->where('provider', 'Digiflazz')
            ->where('df_message', 'LIKE', '%[SALDO HABIS]%')
            ->where('created_at', '>=', now()->subHours(24))
            ->orderBy('created_at', 'asc')
            ->get();

        if ($pendingOrders->isEmpty()) {
            $this->info('✅ Tidak ada order pending saldo habis.');
            return;
        }

        $this->info("🔄 Ditemukan {$pendingOrders->count()} order pending saldo habis...");

        // Cek saldo dulu sebelum retry
        $digiflazz = app(DigiflazzService::class);
        $balanceStr = $digiflazz->getBalance();

        if (!$balanceStr || str_starts_with($balanceStr, '❌')) {
            $this->error("❌ Gagal cek saldo Digiflazz: {$balanceStr}");
            return;
        }

        // Parse saldo dari string "Rp 1.234.567" → integer
        $saldo = (int) preg_replace('/[^0-9]/', '', $balanceStr);

        if ($saldo <= 0) {
            $this->warn("⏳ Saldo Digiflazz masih Rp 0, skip retry.");
            return;
        }

        $this->info("💰 Saldo Digiflazz: {$balanceStr}");

        $retried = 0;
        $failed  = 0;

        foreach ($pendingOrders as $order) {
            // Cek apakah saldo cukup untuk order ini (estimasi dari seller_price)
            $estimatedCost = $order->seller_price ?? $order->price ?? 0;

            if ($estimatedCost > $saldo) {
                $this->warn("⏭️ Skip [{$order->order_id}] — estimasi harga Rp " . number_format($estimatedCost) . " > saldo tersisa");
                continue;
            }

            $this->info("🔄 Retry order [{$order->order_id}]...");

            try {
                // Reset status sebelum retry
                $order->update([
                    'buy_status' => 'Proses',
                    'df_message' => 'Retry otomatis — saldo sudah terisi.',
                ]);

                $digiflazz->process($order);
                $retried++;

                // Kurangi estimasi saldo
                $saldo -= $estimatedCost;

                $this->info("✅ Order [{$order->order_id}] berhasil di-retry (status: {$order->fresh()->buy_status})");

                // Delay antar retry
                sleep(2);
            } catch (\Throwable $e) {
                $failed++;
                Log::error("❌ [RETRY] Gagal retry [{$order->order_id}]: " . $e->getMessage());
                $this->error("❌ Gagal retry [{$order->order_id}]: " . $e->getMessage());
            }
        }

        $this->info("📊 Selesai. Retried: {$retried} | Failed: {$failed}");
        Log::info("[RETRY-DIGIFLAZZ] Selesai. Retried: {$retried} | Failed: {$failed}");
    }
}
