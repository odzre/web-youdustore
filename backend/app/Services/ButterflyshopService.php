<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Services\NotificationService;

class ButterflyshopService
{
    protected string  $baseUrl = 'https://api.butterflyshop.id/api/v2';
    protected ?string $apiKey;
    protected ?string $secretToken;

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $this->apiKey = $settings['butterflyshop.api_key'] ?? null;
        $this->secretToken = $settings['butterflyshop.secret_token'] ?? null;
    }

    // =========================================================
    //  🚀 PROSES ORDER
    // =========================================================

    public function process(Order $order): void
    {
        try {
            if (empty($this->apiKey) || empty($this->secretToken)) {
                $this->handleFailed($order, 'API Key atau Secret Token Butterflyshop belum dikonfigurasi.');
                return;
            }

            // Format target: id_games|server_games (kosongkan server jika tidak ada)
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
            $callbackUrl = url('/api/butterflyshop/callback');

            for ($i = 1; $i <= $quantity; $i++) {

                $partnerId = $order->order_id . ($quantity > 1 ? "-Q{$i}" : "");

                $payload = [
                    'api_key'         => $this->apiKey,
                    'code'            => $order->code_product,
                    'data'            => $target,
                    'referenceNumber' => $partnerId,
                    'callback_url'    => $callbackUrl,
                ];

                Log::info("📤 [BUTTERFLYSHOP] Kirim order [{$partnerId}] ({$i}/{$quantity})", [
                    'payload' => $payload,
                ]);

                $response = Http::withHeaders([
                    'X-API-KEY' => $this->secretToken,
                    'Content-Type' => 'application/json',
                ])->post("{$this->baseUrl}/order", $payload);

                $result = $response->json();

                Log::info("📥 [BUTTERFLYSHOP] Response [{$partnerId}]", [
                    'result' => $result,
                    'status' => $response->status(),
                ]);

                if ($response->status() === 400) {
                    $msg = $result['message'] ?? 'Saldo Tidak Mencukupi.';
                    if (str_contains(strtolower($msg), 'saldo') || str_contains(strtolower($msg), 'balance') || str_contains(strtolower($msg), 'mencukupi')) {
                        $this->handleInsufficientBalance($order, $msg);
                        return;
                    }
                }

                if (!$response->successful()) {
                    $msg = $result['message'] ?? 'HTTP error dari Butterflyshop: ' . $response->status();
                    $this->handleFailed($order, $msg);
                    return;
                }

                if (!($result['status'] ?? false)) {
                    $this->handleFailed($order, $result['message'] ?? 'Butterflyshop menolak order.');
                    return;
                }

                // ✅ Order diterima
                // Berdasarkan dokumentasi, invoice_number dikembalikan di $result['data']['invoice_number']
                $vendorInvoice = $result['data']['invoice_number'] ?? null;
                $refList[] = $vendorInvoice ?? $partnerId;

                $order->update([
                    'buy_status' => 'Proses',
                    'ref_id'     => $vendorInvoice ?? $partnerId, // fallback ke partnerId jika vendorInvoice tidak ada
                    'df_message' => "Pesanan diterima Butterflyshop ({$i}/{$quantity}), menunggu proses.",
                ]);

                Log::info("✅ [BUTTERFLYSHOP] Order diterima ({$i}/{$quantity}), vendor_invoice={$vendorInvoice}");

                // Delay antar order agar tidak terlalu cepat
                if ($i < $quantity) {
                    sleep(1);
                }
            }

            // Update ringkasan ref
            if ($order->buy_status !== 'Gagal') {
                $order->update([
                    'df_message' => 'Terkirim ke Butterflyshop (' . implode(', ', $refList) . ')',
                ]);
            }

        } catch (\Throwable $e) {
            Log::error("❌ [BUTTERFLYSHOP] Exception [{$order->order_id}]: " . $e->getMessage());
            $this->handleFailed($order, 'Exception: ' . $e->getMessage());
        }
    }

    // =========================================================
    //  🔄 CEK STATUS MANUAL
    // =========================================================

    public function checkStatus(Order $order): array
    {
        try {
            if (empty($this->apiKey) || empty($this->secretToken)) {
                return ['success' => false, 'message' => 'API Key atau Secret Token Butterflyshop belum dikonfigurasi.'];
            }

            $vendorOrderId = $order->ref_id ?? $order->order_id;

            $payload = [
                'api_key'  => $this->apiKey,
                'order_id' => $vendorOrderId,
            ];

            $response = Http::withHeaders([
                'X-API-KEY' => $this->secretToken,
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/check-status", $payload);

            $result = $response->json();

            Log::info("🔄 [BUTTERFLYSHOP] Cek status [{$order->order_id}] → [{$vendorOrderId}]", [
                'result' => $result,
            ]);

            if (!$response->successful() || !($result['status'] ?? false)) {
                return ['success' => false, 'message' => $result['message'] ?? 'Gagal cek status.'];
            }

            $data           = $result['data'];
            $vendorStatus   = strtolower($data['transaction_status'] ?? '');
            $keterangan     = $data['note'] ?? '';
            $sn             = $data['serial_number'] ?? null;

            // Mapping status Butterflyshop → buy_status kita
            switch ($vendorStatus) {
                case 'sukses':
                case 'sandbox - sukses':
                case 'success':
                    $order->update([
                        'buy_status'    => 'Sukses',
                        'serial_number' => $sn ?? $order->serial_number,
                        'df_message'    => $keterangan ?: 'Transaksi sukses di Butterflyshop.',
                    ]);
                    break;

                case 'gagal':
                case 'failed':
                case 'error':
                    $order->update([
                        'buy_status' => 'Gagal',
                        'df_message' => $keterangan ?: "Butterflyshop: {$vendorStatus}",
                    ]);
                    break;

                case 'proses':
                case 'pending':
                default:
                    $order->update([
                        'buy_status' => 'Proses',
                        'df_message' => $keterangan ?: "Butterflyshop: {$vendorStatus}",
                    ]);
                    break;
            }

            return [
                'success'          => true,
                'vendor_status'    => $vendorStatus,
                'keterangan'       => $keterangan,
                'sn'               => $sn,
            ];
        } catch (\Throwable $e) {
            Log::error("❌ [BUTTERFLYSHOP] Exception cek status [{$order->order_id}]: " . $e->getMessage());
            return ['success' => false, 'message' => 'Exception: ' . $e->getMessage()];
        }
    }

    // =========================================================
    //  💰 CEK SALDO
    // =========================================================

    public function getBalance(): ?string
    {
        return Cache::remember('butterflyshop_balance', now()->addMinutes(5), function () {
            try {
                if (empty($this->apiKey) || empty($this->secretToken)) {
                    return null;
                }

                $response = Http::withHeaders([
                    'X-API-KEY' => $this->secretToken,
                ])->get("{$this->baseUrl}/check-balance", [
                    'api_key' => $this->apiKey,
                ]);

                $result = $response->json();

                if ($response->successful() && ($result['status'] ?? false)) {
                    $saldo = (float) ($result['data']['balance'] ?? 0);
                    return 'Rp ' . number_format($saldo, 0, ',', '.');
                }

                Log::warning('⚠️ [BUTTERFLYSHOP] Balance warning', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);

                return '❌ ' . ($result['message'] ?? 'Gagal ambil saldo');
            } catch (\Throwable $e) {
                Log::error('❌ [BUTTERFLYSHOP] Exception saat ambil saldo', [
                    'message' => $e->getMessage(),
                ]);
                return '❌ Error mengambil saldo';
            }
        });
    }

    // =========================================================
    //  ⚠️ HANDLE FAILED & PENDING SALDO
    // =========================================================

    private function handleFailed(Order $order, string $message): void
    {
        $order->update([
            'buy_status' => 'Gagal',
            'df_message' => $message,
        ]);

        Log::warning('🔔 [BUTTERFLYSHOP] Order gagal', [
            'order_id' => $order->order_id,
            'message'  => $message,
        ]);

        app(NotificationService::class)->notifyAdminOrderFailed($order);
    }

    private function handleInsufficientBalance(Order $order, string $message): void
    {
        $order->update([
            'buy_status' => 'Pending',
            'df_message' => '[SALDO HABIS] ' . $message . ' — akan otomatis retry saat saldo terisi.',
        ]);

        Log::warning('⏳ [BUTTERFLYSHOP] Order pending (saldo habis)', [
            'order_id' => $order->order_id,
            'message'  => $message,
        ]);

        app(NotificationService::class)->notifyAdminOrderFailed($order);
    }
}
