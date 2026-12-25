<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Services\NotificationService;

class GamezoneService
{
    protected string  $baseUrl   = 'https://gamezoneshop.id';
    protected ?string $apiKey;

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $this->apiKey = $settings['gamezone.apikey'] ?? null;
    }

    // =========================================================
    //  🚀 PROSES ORDER
    // =========================================================

    public function process(Order $order): void
    {
        try {
            if (empty($this->apiKey)) {
                $this->handleFailed($order, 'API Key GamezoneShop belum dikonfigurasi.');
                return;
            }

            // Format target: id_games|server_games  (kosongkan server jika tidak ada)
            $target = trim($order->id_games ?? '');
            if (!empty($order->server_games)) {
                $target .= '|' . trim($order->server_games);
            }

            if (empty($target)) {
                $this->handleFailed($order, 'Target / ID tujuan kosong.');
                return;
            }

            $quantity = max(1, (int)($order->quantity ?? 1));
            $refList  = [];
            $callbackUrl = url('/api/gamezone/callback');

            for ($i = 1; $i <= $quantity; $i++) {

                $partnerId = $order->order_id . ($quantity > 1 ? "-Q{$i}" : "");

                $payload = [
                    'api_key'    => $this->apiKey,
                    'service_id' => $order->code_product,
                    'target'     => $target,
                    'kontak'     => $order->whatsapp ?? '',
                    'partner_id' => $partnerId,
                    'callback'   => $callbackUrl,
                ];

                Log::info("📤 [GAMEZONE] Kirim order [{$partnerId}] ({$i}/{$quantity})", [
                    'payload' => $payload,
                ]);

                $response = Http::asForm()->post("{$this->baseUrl}/api/order", $payload);
                $result   = $response->json();

                Log::info("📥 [GAMEZONE] Response [{$partnerId}]", [
                    'result' => $result,
                ]);

                if (!$response->successful()) {
                    $this->handleFailed($order, 'HTTP error dari GamezoneShop: ' . $response->status());
                    return;
                }

                if (!($result['status'] ?? false)) {
                    $this->handleFailed($order, $result['msg'] ?? 'Gamezone menolak order.');
                    return;
                }

                // ✅ Order diterima
                $gamezonOrderId = $result['data']['id'] ?? null;
                $refList[] = $gamezonOrderId ?? $partnerId;

                $order->update([
                    'buy_status' => 'Proses',
                    'ref_id'     => $gamezonOrderId,
                    'df_message' => "Pesanan diterima GamezoneShop ({$i}/{$quantity}), menunggu proses.",
                ]);

                Log::info("✅ [GAMEZONE] Order diterima ({$i}/{$quantity}), gamezone_id={$gamezonOrderId}");

                // Delay antar order agar tidak terlalu cepat
                if ($i < $quantity) {
                    sleep(1);
                }
            }

            // Update ringkasan ref
            if ($order->buy_status !== 'Gagal') {
                $order->update([
                    'df_message' => 'Terkirim ke GamezoneShop (' . implode(', ', $refList) . ')',
                ]);
            }

        } catch (\Throwable $e) {
            Log::error("❌ [GAMEZONE] Exception [{$order->order_id}]: " . $e->getMessage());
            $this->handleFailed($order, 'Exception: ' . $e->getMessage());
        }
    }

    // =========================================================
    //  🔄 CEK STATUS MANUAL (karena Gamezone tidak pakai webhook)
    // =========================================================

    public function checkStatus(Order $order): array
    {
        try {
            if (empty($this->apiKey)) {
                return ['success' => false, 'message' => 'API Key GamezoneShop belum dikonfigurasi.'];
            }

            // Gunakan gamezone order_id (ref_id) jika ada, fallback ke order_id kita
            $gamezonOrderId = $order->ref_id ?? $order->order_id;

            $response = Http::asForm()->post("{$this->baseUrl}/api/status", [
                'api_key'  => $this->apiKey,
                'action'   => 'status',
                'order_id' => $gamezonOrderId,
            ]);

            $result = $response->json();

            Log::info("🔄 [GAMEZONE] Cek status [{$order->order_id}] → [{$gamezonOrderId}]", [
                'result' => $result,
            ]);

            if (!($result['status'] ?? false)) {
                return ['success' => false, 'message' => $result['msg'] ?? 'Gagal cek status.'];
            }

            $data           = $result['data'];
            $gamezonStatus  = strtolower($data['status'] ?? '');
            $keterangan     = $data['keterangan'] ?? '';
            $sn             = $data['sn'] ?? null;  // serial number jika ada

            // Mapping status Gamezone → buy_status kita
            switch ($gamezonStatus) {
                case 'success':
                    $order->update([
                        'buy_status'    => 'Sukses',
                        'serial_number' => $sn ?? $order->serial_number,
                        'df_message'    => $keterangan ?: 'Transaksi sukses di GamezoneShop.',
                    ]);
                    break;

                case 'cancel':
                case 'refund':
                    $order->update([
                        'buy_status' => 'Gagal',
                        'df_message' => $keterangan ?: "Gamezone: {$gamezonStatus}",
                    ]);
                    break;

                case 'processing':
                case 'pending':
                default:
                    $order->update([
                        'buy_status' => 'Proses',
                        'df_message' => $keterangan ?: "Gamezone: {$gamezonStatus}",
                    ]);
                    break;
            }

            return [
                'success'          => true,
                'gamezone_status'  => $gamezonStatus,
                'keterangan'       => $keterangan,
                'sn'               => $sn,
            ];
        } catch (\Throwable $e) {
            Log::error("❌ [GAMEZONE] Exception cek status [{$order->order_id}]: " . $e->getMessage());
            return ['success' => false, 'message' => 'Exception: ' . $e->getMessage()];
        }
    }

    // =========================================================
    //  💰 CEK SALDO
    // =========================================================

    public function getBalance(): ?string
    {
        return Cache::remember('gamezone_balance', now()->addMinutes(5), function () {
            try {
                if (empty($this->apiKey)) {
                    return null;
                }

                $response = Http::asForm()->post("{$this->baseUrl}/api/saldo", [
                    'api_key' => $this->apiKey,
                ]);

                $data = $response->json();

                if ($response->successful() && ($data['status'] ?? false)) {
                    $saldo = (int) ($data['data'] ?? 0);
                    return 'Rp ' . number_format($saldo, 0, ',', '.');
                }

                Log::warning('⚠️ [GAMEZONE] Balance warning', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);

                return '❌ ' . ($data['msg'] ?? 'Gagal ambil saldo');
            } catch (\Throwable $e) {
                Log::error('❌ [GAMEZONE] Exception saat ambil saldo', [
                    'message' => $e->getMessage(),
                ]);
                return '❌ Error mengambil saldo';
            }
        });
    }

    // =========================================================
    //  ⚠️ HANDLE FAILED
    // =========================================================

    private function handleFailed(Order $order, string $message): void
    {
        $order->update([
            'buy_status' => 'Gagal',
            'df_message' => $message,
        ]);

        Log::warning('🔔 [GAMEZONE] Order gagal', [
            'order_id' => $order->order_id,
            'message'  => $message,
        ]);

        app(NotificationService::class)->notifyAdminOrderFailed($order);
    }
}
