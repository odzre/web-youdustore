<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class MytopupkuService
{
    protected ?string $apiKey;
    protected ?string $xApiKey;
    protected string $baseUrl = 'https://api.mytopupku.com/api/v2';

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $this->apiKey  = $settings['mytopupku.api_key'] ?? null;
        $this->xApiKey = $settings['mytopupku.x_api_key'] ?? null;
    }

    /**
     * 🚀 Proses order ke MYTOPUPKU
     */
    public function process(Order $order): void
    {
        try {
            if (!$this->apiKey || !$this->xApiKey) {
                $this->handleFailed($order, 'API MYTOPUPKU belum dikonfigurasi.');
                return;
            }

            $target = trim($order->id_games ?? '');
            if (empty($target)) {
                $this->handleFailed($order, 'ID tujuan kosong.');
                return;
            }

            $order->update([
                'buy_status' => 'Proses',
                'df_message' => 'Mengirim ke MYTOPUPKU...',
            ]);

            // Format data: ID|Server
            $data = $target;
            if (!empty($order->server_games)) {
                $data = $target . '|' . $order->server_games;
            }

            $payload = [
                'api_key'         => $this->apiKey,
                'code'            => $order->code_product,
                'referenceNumber' => $order->order_id,
                'data'            => $data,
                'callback_url'    => url('/api/mytopupku/callback'),
            ];

            Log::info("📦 [MYTOPUPKU] Payload [{$order->order_id}]", $payload);

            $response = Http::withHeaders([
                'X-API-KEY'    => $this->xApiKey,
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ])->post("{$this->baseUrl}/order", $payload);

            $responseData = $response->json() ?? [];

            Log::info("📥 [MYTOPUPKU] Response [{$order->order_id}]", $responseData);

            if ($response->successful() && ($responseData['status'] ?? false) === true) {
                $invoiceNumber = $responseData['data']['invoice_number'] ?? null;

                $order->update([
                    'ref_id'     => $invoiceNumber ?? $order->ref_id,
                    'buy_status' => 'Proses',
                    'df_message' => 'Terkirim ke MYTOPUPKU',
                ]);

                Log::info("✅ [MYTOPUPKU] Order terkirim [{$order->order_id}] ref={$invoiceNumber}");
            } else {
                $msg = $responseData['message'] ?? 'Response gagal dari MYTOPUPKU.';
                $this->handleFailed($order, $msg);
            }
        } catch (\Throwable $e) {
            Log::error("❌ [MYTOPUPKU] Exception [{$order->order_id}]: " . $e->getMessage());
            $this->handleFailed($order, 'Exception: ' . $e->getMessage());
        }
    }

    /**
     * 🔁 Update status gagal order
     */
    private function handleFailed(Order $order, string $message): void
    {
        $order->update([
            'buy_status' => 'Gagal',
            'df_message' => $message,
        ]);
    }

    /**
     * 💰 Ambil saldo akun MYTOPUPKU (cache 5 menit)
     */
    public function getBalance(): ?string
    {
        return Cache::remember('mytopupku_balance', now()->addMinutes(5), function () {
            try {
                if (empty($this->apiKey) || empty($this->xApiKey)) {
                    return null;
                }

                $response = Http::withHeaders([
                    'X-API-KEY' => $this->xApiKey,
                    'Accept'    => 'application/json',
                ])->get("{$this->baseUrl}/check-balance", [
                    'api_key' => $this->apiKey,
                ]);

                $data = $response->json();

                if ($response->successful() && ($data['status'] ?? false)) {
                    $saldo = $data['data']['balance'] ?? 0;
                    return 'Rp ' . number_format((float)$saldo, 0, ',', '.');
                }

                Log::warning('⚠️ [MYTOPUPKU] Balance warning', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);

                return '❌ ' . ($data['message'] ?? 'Gagal ambil saldo');
            } catch (\Throwable $e) {
                Log::error('❌ [MYTOPUPKU] Exception saat ambil saldo', [
                    'message' => $e->getMessage(),
                ]);
                return '❌ Error mengambil saldo';
            }
        });
    }
}
