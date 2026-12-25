<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Models\SaldoLog;
use App\Services\OdzreService;
use App\Services\NotificationService;
use App\Services\DigiflazzService;
use App\Services\VipResellerService;
use App\Services\MoogoldService;
use App\Services\ExcellStoreService;
use App\Services\AccountService;
use App\Services\YigamesService;
use App\Services\BostGameService;
use App\Services\TokovoucherService;
use App\Services\TokofransService;
use App\Services\StockService;
use App\Services\GamezoneService;
use App\Events\PaymentStatusUpdated;
use App\Events\RealtimeTransaction;

/**
 * CheckOdzreOrderStatus
 *
 * Fallback polling untuk order GoPay Merchant / OrderKuota yang
 * masih UNPAID setelah beberapa saat. Berguna jika webhook dari
 * Odzre gagal diterima.
 *
 * Dijalankan otomatis setiap 2 menit via Scheduler.
 *   php artisan order:check-odzre
 */
class CheckOdzreOrderStatus extends Command
{
    protected $signature   = 'order:check-odzre';
    protected $description = 'Fallback polling status pembayaran GoPay Merchant & OrderKuota dari Odzre';

    public function handle(): int
    {
        // Ambil order yang payment_status masih UNPAID dan provider = odzre
        $orders = Order::whereIn('provider_payment', ['gopay_merchant', 'orderkouta'])
            ->where('payment_status', 'UNPAID')
            ->whereNotNull('payment_code')      // reffid harus ada
            ->where('expired_time', '>', now()->timestamp)  // belum expired di sisi kita
            ->get();

        // Fallback: cari via payment_method jika tidak ada kolom provider_payment
        if ($orders->isEmpty()) {
            $orders = Order::whereIn('payment_method', ['GOPAY_MERCHANT', 'ORDERKOUTA'])
                ->where('payment_status', 'UNPAID')
                ->whereNotNull('payment_code')
                ->get();
        }

        if ($orders->isEmpty()) {
            $this->info('✅ Tidak ada order Odzre yang perlu dicek.');
            return 0;
        }

        $this->info("🔍 Mengecek {$orders->count()} order Odzre...");

        $odzre    = app(OdzreService::class);
        $notifier = app(NotificationService::class);

        foreach ($orders as $order) {
            try {
                $reffid   = $order->payment_code;
                $provider = strtolower($order->payment_method ?? '');

                // Pilih endpoint check berdasarkan metode pembayaran
                if (str_contains($provider, 'gopay')) {
                    $result = $odzre->checkGopayStatus($reffid);
                } else {
                    $result = $odzre->checkOrderkoutaStatus($reffid);
                }

                if (!($result['success'] ?? false)) {
                    $this->warn("⚠️  [{$order->order_id}] Gagal cek: " . ($result['message'] ?? '-'));
                    continue;
                }

                $status = OdzreService::normalizeStatus($result['status'] ?? 'PENDING');
                $this->info("  [{$order->order_id}] Status Odzre: {$status}");

                if ($status === 'PAID' && $order->payment_status !== 'PAID') {
                    DB::transaction(function () use ($order, $notifier) {
                        $order->update([
                            'payment_status' => 'PAID',
                            'buy_status'     => 'Proses',
                        ]);

                        $this->dispatchToProvider($order);

                        event(new PaymentStatusUpdated($order));
                        event(new RealtimeTransaction($order));
                        $notifier->paymentSuccess($order);
                    });

                    $this->info("    ✅ PAID → dispatch provider {$order->provider}");

                } elseif ($status === 'EXPIRED' && $order->payment_status !== 'EXPIRED') {
                    $order->update([
                        'payment_status' => 'EXPIRED',
                        'buy_status'     => 'Batal',
                    ]);
                    event(new PaymentStatusUpdated($order));
                    $notifier->paymentExpired($order);

                    $this->warn("    ⌛ EXPIRED");
                }

            } catch (\Throwable $e) {
                Log::error("❌ [ODZRE CHECK] Exception order {$order->order_id}: " . $e->getMessage());
                $this->error("    ❌ Exception: " . $e->getMessage());
            }
        }

        $this->info('✅ Selesai mengecek semua order Odzre.');
        return 0;
    }

    private function dispatchToProvider(Order $order): void
    {
        try {
            app(\App\Services\OrderProviderDispatcher::class)->dispatch($order);
        } catch (\Throwable $e) {
            Log::error("❌ [ODZRE CHECK] Dispatch provider gagal [{$order->order_id}]: " . $e->getMessage());
        }
    }
}
