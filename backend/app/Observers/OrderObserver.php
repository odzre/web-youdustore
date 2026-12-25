<?php

namespace App\Observers;

use App\Models\Game;
use App\Models\Order;
use App\Services\PointService;
use Illuminate\Support\Facades\Log;
use Outerweb\Settings\Models\Setting;

class OrderObserver
{
    /**
     * Dipanggil SEBELUM order di-save ke database.
     * Auto-generate serial number custom menggunakan prefix dari setting.
     * Format: {PREFIX}-{random_11_digit}SN
     * Contoh: DYY-30862182687SN
     *
     * ⚡ Khusus layanan PLN: SN asli dari provider dipertahankan (token listrik).
     */
    public function updating(Order $order): void
    {
        // Hanya jika serial_number baru saja diubah dan tidak kosong
        if ($order->isDirty('serial_number') && filled($order->serial_number)) {

            // ⚡ Cek apakah order ini untuk layanan PLN → gunakan SN asli dari provider
            $game = Game::where('title', $order->games)->first();
            if ($game && $game->category) {
                if (stripos($game->category->title, 'pln') !== false) {
                    Log::info("⚡ [SN] PLN order — SN asli dari provider dipertahankan", [
                        'order_id' => $order->order_id,
                        'sn'       => $order->serial_number,
                    ]);
                    return; // Jangan ganti SN, biarkan SN asli dari provider
                }
            }

            // 🎫 Produk manual/voucher/apps_premium → SN asli dipertahankan
            // Provider yang SN-nya berupa key/kode penting (jangan diganti): manual, stock, rezzxtools
            $skipTypes     = ['manual', 'voucher', 'apps_premium'];
            $skipProviders = ['manual', 'stock', 'rezzxtools', 'vipbestmods', 'fluorite'];

            $orderType     = strtolower(trim($order->type ?? ''));
            $orderProvider = strtolower(trim($order->provider ?? ''));

            if (in_array($orderType, $skipTypes) || in_array($orderProvider, $skipProviders)) {
                Log::info("🎫 [SN] Produk {$orderType}/{$orderProvider} — SN asli dipertahankan", [
                    'order_id' => $order->order_id,
                    'sn'       => $order->serial_number,
                ]);
                return;
            }

            $prefix = Setting::where('key', 'general.order_prefix')->value('value') ?? 'NVD';
            $prefixUpper = strtoupper($prefix);

            // Skip jika sudah menggunakan format custom (hindari regenerasi)
            if (!str_ends_with($order->serial_number, 'SN') || !str_starts_with($order->serial_number, $prefixUpper . '-')) {
                $random = mt_rand(10000000000, 99999999999); // 11 digit random
                $order->serial_number = $prefixUpper . '-' . $random . 'SN';
            }
        }
    }

    /**
     * Dipanggil setiap kali Order di-update.
     * Jika buy_status berubah menjadi 'Sukses', berikan point ke user.
     */
    public function updated(Order $order): void
    {
        // Cek apakah buy_status baru saja berubah menjadi 'Sukses'
        if (
            $order->wasChanged('buy_status') &&
            $order->buy_status === 'Sukses'
        ) {
            try {
                app(PointService::class)->earnPoints($order);
            } catch (\Throwable $e) {
                Log::error("❌ [POINT] Gagal memberikan point untuk order {$order->order_id}: {$e->getMessage()}");
            }
        }
    }
}
