<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class BostGameService
{
    protected string $apiUrlV1 = 'https://api.bostgame.com/v1/order';
    protected string $apiUrlV2 = 'https://api.bostgame.com/v2/order';
    protected string $userUrl  = 'https://api.bostgame.com/v1/user';
    protected ?string $apiKey;
    protected string $callbackUrl;

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $this->apiKey      = $settings['bostgame.api_key'] ?? env('BOSTGAME_API_KEY');
        $this->callbackUrl = rtrim(env('APP_URL'), '/') . '/api/bostgame/callback';
    }


    public function process(Order $order, bool $useV2 = true): bool
    {
        if (!$this->apiKey) {
            Log::error("❌ [BOSTGAME] API key missing. Cannot process order {$order->order_id}");
            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => 'API Key BOSTGAME belum diatur',
            ]);
            return false;
        }


        if (empty($order->code_product) || empty($order->id_games)) {
            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => 'Data order tidak lengkap (kode produk atau user ID kosong)',
            ]);
            return false;
        }

        try {
            $payload = [
                'product_code' => $order->code_product,
                'user_id'      => $order->id_games,
                'server_id'    => $order->server_games,
                'trx_id'       => $order->order_id,
                'callback_url' => $this->callbackUrl,
            ];

            $endpoint = $useV2 ? $this->apiUrlV2 : $this->apiUrlV1;

            Log::info("📤 [BOSTGAME] Sending order", [
                'order_id' => $order->order_id,
                'endpoint' => $endpoint,
                'payload'  => $payload,
                'callback' => $this->callbackUrl,
            ]);

            $response = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->withHeaders([
                    'Authorization' => $this->apiKey,
                    'Accept'        => 'application/json',
                    'Content-Type'  => 'application/json',
                ])->post($endpoint, $payload);

            $json = $response->json() ?? [];

            if (!$response->successful()) {
                Log::error("❌ [BOSTGAME] API error", [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);

                $order->update([
                    'buy_status' => 'Gagal',
                    'df_message' => $this->mapErrorMessage($json['message'] ?? 'UNKNOWN_ERROR'),
                ]);

                return false;
            }


            $data = $json['data'] ?? [];
            $message = $json['message'] ?? 'Order berhasil dikirim ke BOSTGAME';


            $status = strtoupper($data['status'] ?? '');
            $buyStatus = match ($status) {
                'SUCCESS' => 'Berhasil',
                'FAILED', 'REFUNDED' => 'Gagal',
                'PENDING', 'PAID', 'PARTIAL_SUCCESS' => 'Proses',
                default => 'Proses',
            };

            $order->update([
                'buy_status'       => $buyStatus,
                'ref_id'           => $payload['trx_id'],
                'serial_number'    => $data['invoice_number'] ?? null, 
                'df_message'       => $message,
            ]);

            if (isset($data['response_note'])) {
                $order->update(['note' => $data['response_note']]);
            }

               Log::info("✅ [BOSTGAME] Order sukses {$order->order_id}", $data);

            return true;
        } catch (\Throwable $e) {
            Log::error("⚠️ [BOSTGAME] Exception: {$e->getMessage()}", [
                'order_id' => $order->order_id,
            ]);

            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => 'Error saat menghubungi API BOSTGAME: ' . $e->getMessage(),
            ]);

            return false;
        }
    }

    public function getBalance(): ?string
    {
        return Cache::remember('bostgame_balance', now()->addMinutes(5), function () {
            try {
                if (empty($this->apiKey)) {
                    return null;
                }

                $response = Http::withOptions(['force_ip_resolve' => 'v4'])
                    ->withHeaders([
                        'Authorization' => $this->apiKey,
                        'Accept'        => 'application/json',
                    ])->get($this->userUrl);

                $data = $response->json();

                if ($response->successful() && isset($data['data']['user_balance'])) {
                    $balance = (float) $data['data']['user_balance'];
                    Log::info('💰 [BOSTGAME] Saldo berhasil diambil (IPv4 OK)', [
                        'balance' => $balance,
                    ]);
                    return 'Rp ' . number_format($balance, 0, ',', '.');
                }

                Log::warning('⚠️ [BOSTGAME] Balance warning', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);

                return '❌ ' . ($data['message'] ?? 'Gagal ambil saldo');
            } catch (\Throwable $e) {
                Log::error('❌ [BOSTGAME] Exception saat ambil saldo', [
                    'message' => $e->getMessage(),
                ]);
                return '❌ Error mengambil saldo';
            }
        });
    }

    /**
     * 🧩 Map kode error dari BostGame ke pesan deskriptif
     */
    protected function mapErrorMessage(string $code): string
    {
        return match ($code) {
            'API_KEY_NOT_FOUND' => 'Apikey tidak valid atau tidak ditemukan.',
            'IP_NOT_WHITELISTED' => 'IP Address tidak masuk whitelist server.',
            'INSUFFICIENT_BALANCE' => 'Saldo tidak mencukupi.',
            'INVOICE_NOT_FOUND' => 'Nomor invoice tidak ditemukan.',
            'INVALID_USER_ID' => 'User ID tidak ditemukan.',
            'NICKNAME_NOT_FOUND' => 'Nickname tidak ditemukan.',
            'DUPLICATE_TRX_ID' => 'trx_id telah digunakan sebelumnya.',
            'PRODUCT_NOT_FOUND' => 'Kode produk tidak ditemukan.',
            'PRODUCT_INACTIVE' => 'Produk sedang tidak aktif.',
            'INVALID_CALLBACK_URL' => 'Callback URL tidak valid.',
            'PAYMENT_METHOD_NOT_ALLOWED' => 'Metode pembayaran tidak diizinkan.',
            'SERVER_ERROR' => 'Server BostGame mengalami error.',
            default => 'Terjadi kesalahan tak dikenal dari BostGame.',
        };
    }
}
