<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Services\GamezoneService;
use App\Services\NotificationService;
use App\Services\RefundService;
use App\Models\DigiflazzSellerOrder;
use App\Events\BuyStatusUpdated;
use App\Events\RealtimeTransaction;

/**
 * CheckGamezoneOrderStatus
 *
 * Karena Gamezone tidak memiliki webhook realtime, command ini harus dijalankan
 * secara berkala (setiap 2 menit via Scheduler) untuk mengecek status semua
 * order Gamezone yang masih berstatus "Proses".
 *
 * Menjalankan manual:
 *   php artisan order:check-gamezone
 */
class CheckGamezoneOrderStatus extends Command
{
    protected $signature   = 'order:check-gamezone';
    protected $description = 'Cek dan update status order GamezoneShop yang masih Proses';

    public function handle(): int
    {
        // Ambil semua order Gamezone yang masih pending/proses
        $orders = Order::where('provider', 'gamezone')
            ->where('buy_status', 'Proses')
            ->whereNotNull('ref_id')      // hanya yang sudah punya Gamezone order ID
            ->where('payment_status', 'PAID')
            ->get();

        if ($orders->isEmpty()) {
            $this->info('✅ Tidak ada order Gamezone yang perlu dicek.');
            return 0;
        }

        $this->info("🔍 Mengecek {$orders->count()} order Gamezone...");

        $gamezone         = app(GamezoneService::class);
        $notifService     = app(NotificationService::class);
        $refundService    = app(RefundService::class);

        foreach ($orders as $order) {
            try {
                $result = $gamezone->checkStatus($order);

                if (!($result['success'] ?? false)) {
                    $this->warn("⚠️  [{$order->order_id}] Gagal cek status: " . ($result['message'] ?? '-'));
                    continue;
                }

                $gamezonStatus = $result['gamezone_status'] ?? 'unknown';
                $this->info("  [{$order->order_id}] Status Gamezone: {$gamezonStatus}");

                // Reload order supaya status terbaru
                $order->refresh();

                // Kirim notifikasi & tangani setelah status diupdate oleh GamezoneService::checkStatus
                if ($order->buy_status === 'Sukses') {
                    $notifService->orderSuccess($order);

                    // Jika ada Digiflazz Seller order yang terhubung — update juga
                    $this->syncDigiflazzSeller($order, 'Sukses', null);

                    // Fire realtime events
                    event(new BuyStatusUpdated($order));
                    event(new RealtimeTransaction($order));

                    // Kirim callback REST API jika ada callback_url
                    if (!empty($order->callback_url)) {
                        app(\App\Http\Controllers\Api\RestapiController::class)->sendCallback($order);
                    }

                    $this->info("    ✅ Sukses");

                } elseif ($order->buy_status === 'Gagal') {
                    $notifService->orderFailed($order);

                    // Refund saldo jika bayar pakai saldo
                    if ($order->payment_method === 'saldo') {
                        $refundService->refund($order, 'Refund otomatis: Gamezone ' . $gamezonStatus);
                    }

                    $this->syncDigiflazzSeller($order, 'Gagal', null);

                    event(new BuyStatusUpdated($order));

                    if (!empty($order->callback_url)) {
                        app(\App\Http\Controllers\Api\RestapiController::class)->sendCallback($order);
                    }

                    $this->warn("    ❌ Gagal");
                }
            } catch (\Throwable $e) {
                Log::error("❌ [GAMEZONE CHECK] Exception order {$order->order_id}: " . $e->getMessage());
                $this->error("    ❌ Exception: " . $e->getMessage());
            }
        }

        $this->info('✅ Selesai mengecek semua order Gamezone.');
        return 0;
    }

    /**
     * Sinkronisasi Digiflazz Seller Order jika order ini terhubung ke seller order.
     */
    private function syncDigiflazzSeller(Order $order, string $buyStatus, ?string $sn): void
    {
        if (empty($order->digiflazz_seller_order_id)) {
            return;
        }

        try {
            $seller = DigiflazzSellerOrder::find($order->digiflazz_seller_order_id);
            if (!$seller) return;

            $seller->update([
                'buy_status'    => $buyStatus,
                'serial_number' => $sn ?? $seller->serial_number,
            ]);

            app(\App\Http\Controllers\Api\DigiflazzSellerController::class)
                ->sendCallbackToDigiflazzSeller(
                    $seller,
                    (object)[
                        'title' => $seller->product,
                        'code'  => $seller->code_product,
                    ],
                    new \Illuminate\Http\Request([
                        'hp'         => $seller->target,
                        'pulsa_code' => $seller->code_product,
                        'ref_id'     => $seller->reference_number,
                    ]),
                    $seller->price
                );
        } catch (\Throwable $e) {
            Log::error('[GAMEZONE CHECK] Gagal sync DigiflazzSeller: ' . $e->getMessage());
        }
    }
}
