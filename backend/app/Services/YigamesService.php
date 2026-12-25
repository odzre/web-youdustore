<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class YigamesService
{
    protected string $apiUrl = 'https://api.yigames.id/api/v2/order';
    protected ?string $secretToken;
    protected ?string $apiKey;
    protected string $callbackUrl;

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $this->secretToken = $settings['yigames.secret_token'] ?? env('YIGAMES_SECRET_TOKEN');
        $this->apiKey      = $settings['yigames.api_key'] ?? env('YIGAMES_API_KEY');
        $this->callbackUrl = rtrim(env('APP_URL'), '/') . '/api/yigames/callback';
    }

    /**
     * 🚀 Kirim order ke YIGAMES
     */
    public function process(Order $order): bool
    {
        if (!$this->secretToken || !$this->apiKey) {
            Log::error("❌ [YIGAMES] Credential missing. Cannot process order {$order->order_id}");
            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => 'Kredensial YIGAMES belum diatur',
            ]);
            return false;
        }

        try {
            $payload = [
                'code'            => $order->code_product,
                'referenceNumber' => $order->order_id,
                'quantity'        => $order->quantity,
                'data'            => $this->buildDataString($order),
                'telp'            => $order->whatsapp,
                'callback_url'    => $this->callbackUrl,
            ];

            Log::info("📤 [YIGAMES] Sending order", $payload);

            $response = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->withHeaders([
                    'Authorization' => "Bearer {$this->secretToken}",
                    'X-API-KEY'     => $this->apiKey,
                    'Accept'        => 'application/json',
                ])
                ->post($this->apiUrl, $payload);

            $json = $response->json() ?? [];

            if (!$response->successful()) {
                Log::error("❌ [YIGAMES] API error", ['body' => $response->body()]);
                $order->update([
                    'buy_status' => 'Gagal',
                    'df_message' => $json['message'] ?? 'Gagal melakukan order ke YIGAMES.',
                ]);
                return false;
            }

            $data = $json['data'] ?? [];
            $message = $json['message'] ?? 'Order berhasil dikirim ke YIGAMES';

            $order->update([
                'buy_status'    => 'Proses',
                'ref_id'        => $data['invoice_number'] ?? $order->ref_id,
                'serial_number' => $data['serial_number'] ?? null,
                'df_message'    => $message,
            ]);

            Log::info("✅ [YIGAMES] Order sukses {$order->order_id}", $data);
            return true;
        } catch (\Throwable $e) {
            Log::error("⚠️ [YIGAMES] Order exception: {$e->getMessage()}");

            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => 'Error saat menghubungi API YIGAMES: ' . $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * 🔧 Format data field untuk dikirim ke API YIGAMES
     */
    protected function buildDataString(Order $order): string
    {
        $parts = [];

        // UID
        if (!empty($order->id_games)) {
            $parts[] = trim($order->id_games);
        }

        // ZONE
        if (!empty($order->server_games)) {
            $parts[] = trim($order->server_games);
        }

        // NOTE:
        // Jangan ambil order_inputs!
        // Order_inputs menyebabkan duplikasi UID|ZONE

        return implode('|', $parts);
    }


    /**
     * 💰 Ambil saldo akun YIGAMES (dipakai widget)
     */
    public function getBalance(): ?string
    {
        try {
            // 🚫 Jangan tampilkan card kalau kredensial kosong
            if (empty($this->apiKey) || empty($this->secretToken)) {
                return null;
            }

            $response = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->secretToken,
                    'X-API-KEY'     => $this->apiKey,
                    'Accept'        => 'application/json',
                ])
                ->get('https://api.yigames.id/api/v2/check-balance');

            $data = $response->json();

            if ($response->successful() && isset($data['data']['balance'])) {
                $balance = (float) $data['data']['balance'];
                return 'Rp ' . number_format($balance, 0, ',', '.');
            }

            return '❌ ' . ($data['message'] ?? 'Gagal ambil saldo');
        } catch (\Throwable $e) {
            return '❌ Error mengambil saldo';
        }
    }
}
