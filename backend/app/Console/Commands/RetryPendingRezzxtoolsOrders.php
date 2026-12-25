<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Services\RezzxtoolsService;
use Illuminate\Support\Facades\Log;

class RetryPendingRezzxtoolsOrders extends Command
{
    protected $signature = 'order:retry-pending-rezzxtools';

    protected $description = 'Retry order RezzxTools yang pending karena saldo habis / rate limit';

    public function handle(): void
    {
        $pendingOrders = Order::where('buy_status', 'Pending')
            ->where('provider', 'rezzxtools')
            ->where(function ($q) {
                $q->where('df_message', 'LIKE', '%[SALDO HABIS]%')
                  ->orWhere('df_message', 'LIKE', '%[RATE LIMIT]%');
            })
            ->where('created_at', '>=', now()->subHours(24))
            ->orderBy('created_at', 'asc')
            ->get();

        if ($pendingOrders->isEmpty()) {
            $this->info('✅ Tidak ada order RezzxTools pending.');
            return;
        }

        $this->info("🔄 Ditemukan {$pendingOrders->count()} order RezzxTools pending...");

        // Cek saldo dulu sebelum retry
        $svc        = app(RezzxtoolsService::class);
        $account    = $svc->getAccount();

        if (!$account || ($account['ok'] ?? false) !== true) {
            $this->error('❌ Gagal cek akun RezzxTools, skip retry.');
            return;
        }

        $balanceCents = (int) ($account['balance_cents'] ?? 0);
        $this->info('💰 Saldo RezzxTools: $' . number_format($balanceCents / 100, 2));

        $retried = 0;
        $failed  = 0;

        foreach ($pendingOrders as $order) {
            $this->info("🔄 Retry order [{$order->order_id}]...");

            try {
                $order->update([
                    'buy_status' => 'Pending',
                    'df_message' => 'Retry otomatis RezzxTools…',
                ]);

                $svc->process($order);
                $retried++;

                $this->info("✅ Order [{$order->order_id}] di-retry (status: {$order->fresh()->buy_status})");
                sleep(2);
            } catch (\Throwable $e) {
                $failed++;
                Log::error("❌ [RETRY-REZZX] Gagal retry [{$order->order_id}]: " . $e->getMessage());
                $this->error("❌ Gagal retry [{$order->order_id}]: " . $e->getMessage());
            }
        }

        $this->info("📊 Selesai. Retried: {$retried} | Failed: {$failed}");
        Log::info("[RETRY-REZZX] Selesai. Retried: {$retried} | Failed: {$failed}");
    }
}
