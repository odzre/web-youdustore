<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NvdStoreService
{
    protected string $baseUrl;
    protected ?string $userKey;
    protected ?string $globalKey;
    protected string $callbackUrl;

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();

        $this->baseUrl = $settings['nvdstore.base_url']
            ?? 'https://api.nvdstore.com/api/v2';

        $this->userKey = $settings['nvdstore.user_api_key']
            ?? env('NVDSTORE_USER_API_KEY');

        $this->globalKey = $settings['nvdstore.global_api_key']
            ?? env('NVDSTORE_GLOBAL_API_KEY');

        $this->callbackUrl = rtrim(env('APP_URL'), '/') . '/api/nvdstore/callback';
    }

    /**
     * 🚀 Kirim order ke NVDSTORE
     */
    public function process(Order $order): bool
    {
        if (!$this->userKey || !$this->globalKey) {

            Log::error("❌ [NVDSTORE] Credential missing", [
                'order_id' => $order->order_id
            ]);

            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => 'Kredensial NVDSTORE belum diatur',
            ]);

            return false;
        }

        try {

            $payload = [
                'code'            => $order->code_product,
                'referenceNumber' => $order->order_id,
                'data'            => $this->buildDataString($order),
                'callback_url'    => $this->callbackUrl,
            ];

            Log::info("📤 [NVDSTORE] Sending order", $payload);

            $response = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->withHeaders([
                    'Authorization' => "Bearer {$this->userKey}",
                    'X-API-KEY'     => $this->globalKey,
                    'Accept'        => 'application/json',
                ])
                ->post($this->baseUrl . '/order', $payload);

            $json = $response->json() ?? [];

            // 🔥 VALIDASI HTTP + BODY RESPONSE
            if (
                !$response->successful()
                || (isset($json['status']) && $json['status'] === false)
                || (isset($json['success']) && $json['success'] === false)
            ) {

                Log::error("❌ [NVDSTORE] API Error", [
                    'http_status' => $response->status(),
                    'body'        => $response->body(),
                ]);

                $order->update([
                    'buy_status' => 'Gagal',
                    'df_message' => $json['message'] ?? 'Gagal order ke NVDSTORE',
                ]);

                return false;
            }

            $data = $json['data'] ?? [];

            $refId = $data['invoice_number'] ?? $order->order_id;

            $order->update([
                'buy_status'    => 'Proses',
                'ref_id'        => $refId,
                'serial_number' => $data['serial_number'] ?? null,
                'df_message'    => $json['message'] ?? 'Order berhasil dikirim ke NVDSTORE',
            ]);

            Log::info("✅ [NVDSTORE] Order sent successfully", [
                'order_id' => $order->order_id,
                'ref_id'   => $refId
            ]);

            return true;
        } catch (\Throwable $e) {

            Log::error("⚠️ [NVDSTORE] Exception", [
                'order_id' => $order->order_id,
                'error'    => $e->getMessage(),
            ]);

            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => 'Error API NVDSTORE: ' . $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * 🔧 Format UID|SERVER
     */
    protected function buildDataString(Order $order): string
    {
        if (!$order->id_games) {
            return '';
        }

        if ($order->server_games) {
            return trim($order->id_games) . '|' . trim($order->server_games);
        }

        return trim($order->id_games);
    }

    /**
     * 💰 Ambil saldo akun
     */
    public function getBalance(): ?string
    {
        try {

            if (!$this->userKey || !$this->globalKey) {
                return null;
            }

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->userKey}",
                'X-API-KEY'     => $this->globalKey,
                'Accept'        => 'application/json',
            ])->get($this->baseUrl . '/check-balance');

            $json = $response->json();

            if (
                $response->successful()
                && isset($json['data']['balance'])
            ) {
                $balance = (float) $json['data']['balance'];

                return 'Rp ' . number_format($balance, 0, ',', '.');
            }

            Log::error("❌ [NVDSTORE] Balance error", [
                'body' => $response->body()
            ]);

            return '❌ ' . ($json['message'] ?? 'Gagal ambil saldo');
        } catch (\Throwable $e) {

            Log::error("⚠️ [NVDSTORE] Balance exception", [
                'error' => $e->getMessage()
            ]);

            return '❌ Error ambil saldo';
        }
    }

    /**
     * 🔍 Manual check status
     */
    public function checkStatus(Order $order): bool
    {
        try {

            if (!$order->ref_id) {
                return false;
            }

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->userKey}",
                'X-API-KEY'     => $this->globalKey,
                'Accept'        => 'application/json',
            ])->post($this->baseUrl . '/check-status', [
                'reference' => $order->ref_id
            ]);

            if (!$response->successful()) {
                return false;
            }

            $json = $response->json();

            $status = $json['data']['transaction_status'] ?? null;
            $serial = $json['data']['serial_number'] ?? null;

            if ($status === 'Sukses') {
                $order->update(['buy_status' => 'Sukses']);
            } elseif ($status === 'Gagal') {
                $order->update(['buy_status' => 'Gagal']);
            } else {
                $order->update(['buy_status' => 'Proses']);
            }

            if ($serial) {
                $order->update(['serial_number' => $serial]);
            }

            if (isset($json['message'])) {
                $order->update(['df_message' => $json['message']]);
            }

            return true;
        } catch (\Throwable $e) {

            Log::error("⚠️ [NVDSTORE] CheckStatus exception", [
                'order_id' => $order->order_id,
                'error'    => $e->getMessage(),
            ]);

            return false;
        }
    }
}
