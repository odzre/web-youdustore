<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class MoogoldService
{
    protected ?string $partnerId;
    protected ?string $secretKey;
    protected float $exchangeRate;

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $this->partnerId   = $settings['moogold.partner'] ?? null;
        $this->secretKey   = $settings['moogold.secret'] ?? null;
        $this->exchangeRate = (float) ($settings['moogold.exchange_rate'] ?? 3540);
    }

    public function process(Order $order): void
    {
        try {
            if (!$this->partnerId || !$this->secretKey) {
                $this->handleFailed($order, 'MooGold Partner/Secret belum dikonfigurasi');
                return;
            }

            $path      = "order/create_order";
            $timestamp = time();

            // Build partnerOrderId: gunakan original jika bukan retry,
            // kalau status lokal Gagal -> kirim partnerOrderId dengan suffix RETRY (tidak disimpan di DB)
            $partnerOrderId = $order->order_id;
            if (strtolower($order->buy_status) === 'gagal') {
                $partnerOrderId = $this->generatePartnerOrderId($order->order_id);
            }

            $variationId = $order->code_product; // HARUS variation_id

            $data = [
                'category'   => 1, // WAJIB 1 atau 2
                'product-id' => $variationId, // tetap dari database
                "quantity"   => (int)($order->quantity ?? 1),
                "User ID"    => $order->id_games,
            ];

            // kirim Server HANYA jika ada isinya
            if (!empty($order->server_games)) {
                $data["Server"] = $order->server_games;
            }

            $payload = [
                "path" => $path,
                "data" => $data,
                "partnerOrderId" => $partnerOrderId,
            ];


            $jsonPayload  = json_encode($payload, JSON_UNESCAPED_SLASHES);
            $stringToSign = $jsonPayload . $timestamp . $path;
            $signature    = hash_hmac('SHA256', $stringToSign, $this->secretKey);
            $authBasic    = base64_encode($this->partnerId . ':' . $this->secretKey);

            Log::info("📤 [MOOGOLD] Send request with partnerOrderId [{$partnerOrderId}]", [
                'local_order_id' => $order->order_id,
                'payload' => $payload,
            ]);

            $response = Http::withHeaders([
                'timestamp'     => $timestamp,
                'auth'          => $signature,
                'Authorization' => 'Basic ' . $authBasic,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ])->withBody($jsonPayload, 'application/json')
                ->post("https://moogold.com/wp-json/v1/api/{$path}");

            $result = $response->json();

            Log::info("📤 [MOOGOLD] Request [{$order->order_id}] result", [
                'partnerOrderId' => $partnerOrderId,
                'result'  => $result,
            ]);

            if ($response->successful() && ($result['status'] ?? false)) {
                $ref_id = $result['account_details']['order_id']
                    ?? $result['data']['order_id']
                    ?? $order->order_id;

                $order->update([
                    'buy_status' => 'Proses',
                    'ref_id'     => $ref_id,
                    'df_message' => $result['message'] ?? 'Order terkirim ke MooGold',
                ]);
            } else {
                $this->handleFailed(
                    $order,
                    $result['err_message'] ?? $result['message'] ?? 'Gagal kirim ke MooGold'
                );
            }
        } catch (\Throwable $e) {
            Log::error("❌ [MOOGOLD] Exception [{$order->order_id}]: " . $e->getMessage());
            $this->handleFailed($order, 'Exception: ' . $e->getMessage());
        }
    }

    private function handleFailed(Order $order, string $message): void
    {
        $order->update([
            'buy_status' => 'Gagal',
            'df_message' => $message,
        ]);
    }

    /**
     * Generate partnerOrderId unik untuk retry tanpa menyimpan ke DB.
     */
    private function generatePartnerOrderId(string $base): string
    {
        return $base . '-RETRY-' . date('YmdHis') . '-' . substr(sha1(uniqid((string) rand(), true)), 0, 6);
    }

    /**
     * 💰 Ambil saldo akun MooGold
     */
    public function getBalance(): ?string
    {
        return Cache::remember('moogold_balance', now()->addMinutes(5), function () {
            try {
                if (empty($this->partnerId) || empty($this->secretKey)) {
                    return null;
                }

                $path = "user/balance";
                $timestamp = time();
                $payload = json_encode(['path' => $path]);
                $stringToSign = $payload . $timestamp . $path;
                $signature = hash_hmac('SHA256', $stringToSign, $this->secretKey);
                $basicAuth = base64_encode($this->partnerId . ':' . $this->secretKey);

                $response = Http::withHeaders([
                    'Authorization' => 'Basic ' . $basicAuth,
                    'auth'          => $signature,
                    'timestamp'     => $timestamp,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                ])->post('https://moogold.com/wp-json/v1/api/' . $path, [
                    'path' => $path,
                ]);

                $data = $response->json();

                if ($response->successful() && isset($data['balance'])) {
                    // Ambil saldo dalam MYR
                    $balanceMyr = round((float) $data['balance'], 2);

                    // Konversi MYR → IDR
                    $balanceIdr = round($balanceMyr * $this->exchangeRate, -3);

                    // Format tampilan agar rapi
                    $formattedIdr = 'Rp ' . number_format($balanceIdr, 0, ',', '.');
                    $formattedMyr = number_format($balanceMyr, 2, '.', ',');

                    return "{$formattedIdr} (MYR {$formattedMyr})";
                }

                Log::warning('⚠️ [MOOGOLD] Balance warning', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                    'json'   => $data,
                ]);

                return '❌ ' . ($data['err_message'] ?? 'Gagal ambil saldo');
            } catch (\Throwable $e) {
                Log::error('❌ [MOOGOLD] Exception saat ambil saldo', [
                    'message' => $e->getMessage(),
                ]);
                return '❌ Error mengambil saldo';
            }
        });
    }
}
