<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class UniPlayService
{
    protected ?string $apiKey;

    protected string $baseUrl = 'https://api-reseller.uniplay.id/v1';

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $this->apiKey = $settings['uniplay.api_key'] ?? null;
    }

    /**
     * Timestamp format wajib sesuai docs: Y-m-d H:i:s
     */
    protected function timestamp(): string
    {
        return now()->format('Y-m-d H:i:s');
    }

    /**
     * Generate UPL-SIGNATURE sesuai dokumentasi UniPlay
     */
    protected function signature(array $payload): string
    {
        $jsonString = json_encode($payload);
        $hmacKey    = $this->apiKey . '|' . $jsonString;

        return hash_hmac('sha512', $jsonString, $hmacKey);
    }

    /**
     * Wrapper request POST UniPlay
     */
    protected function post(string $endpoint, array $payload, ?string $accessToken = null): array
    {
        $url = rtrim($this->baseUrl, '/') . '/' . ltrim($endpoint, '/');

        $signature = $this->signature($payload);

        $headers = [
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
            'UPL-SIGNATURE' => $signature,
        ];

        // token hanya dipakai setelah request /access-token sukses
        if (!empty($accessToken)) {
            $headers['UPL-ACCESS-TOKEN'] = $accessToken;
        }

        $response = Http::withHeaders($headers)
            ->withBody(json_encode($payload), 'application/json')
            ->post($url);

        $json = $response->json();

        return [
            'ok'       => $response->successful(),
            'status'   => $response->status(),
            'json'     => $json,
            'raw_body' => $response->body(),
        ];
    }

    /**
     * 🔑 Get Access Token UniPlay
     * Penting: token UniPlay ONE-TIME USE → tidak boleh dicache.
     */
    public function getAccessToken(): ?string
    {
        try {
            if (empty($this->apiKey)) {
                Log::warning('⚠️ [UNIPLAY] API Key belum diisi di settings');
                return null;
            }

            $payload = [
                'api_key'   => $this->apiKey,
                'timestamp' => $this->timestamp(),
            ];

            $res  = $this->post('/access-token', $payload);
            $json = $res['json'] ?? [];

            Log::info("🔑 [UNIPLAY] Token response raw", [
                'status_http' => $res['status'] ?? null,
                'json'        => $json,
            ]);

            $token = $json['access_token'] ?? null;

            if (!$token) {
                Log::warning('⚠️ [UNIPLAY] access_token tidak ditemukan', [
                    'response' => $json,
                ]);
                return null;
            }

            return $token;
        } catch (\Throwable $e) {
            Log::error('❌ [UNIPLAY] getAccessToken error', [
                'message' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * 💰 Ambil saldo UniPlay Point
     * Saldo boleh dicache 5 menit untuk mengurangi request.
     */
    public function getBalance(): ?string
    {
        return Cache::remember('uniplay_balance', now()->addMinutes(5), function () {

            try {
                if (empty($this->apiKey)) {
                    return null;
                }

                $token = $this->getAccessToken();
                if (!$token) {
                    return '❌ Token UniPlay gagal dibuat';
                }

                $payload = [
                    'api_key'   => $this->apiKey,
                    'timestamp' => $this->timestamp(),
                ];

                $res  = $this->post('/inquiry-saldo', $payload, $token);
                $data = $res['json'] ?? [];

                if (($data['status'] ?? null) === "200") {
                    $saldo = $data['saldo'] ?? '0';
                    $formatted = number_format((float) $saldo, 0, ',', '.');
                    return "UP {$formatted}";
                }

                Log::warning('⚠️ [UNIPLAY] Balance warning', [
                    'result' => $data,
                ]);

                return '❌ ' . ($data['message'] ?? 'Gagal ambil saldo UniPlay');
            } catch (\Throwable $e) {
                Log::error('❌ [UNIPLAY] Exception saat ambil saldo', [
                    'message' => $e->getMessage(),
                ]);
                return '❌ Error mengambil saldo UniPlay';
            }
        });
    }

    /**
     * 📦 Inquiry DTU (Direct Top Up)
     */
    public function inquiryDtu(): array
    {
        try {
            if (empty($this->apiKey)) return [];

            $token = $this->getAccessToken();
            if (!$token) return [];

            $payload = [
                'api_key'   => $this->apiKey,
                'timestamp' => $this->timestamp(),
            ];

            $res  = $this->post('/inquiry-dtu', $payload, $token);
            $data = $res['json'] ?? [];

            if (($data['status'] ?? null) === "200") {
                return $data['list_dtu'] ?? [];
            }

            Log::warning('⚠️ [UNIPLAY] inquiryDtu warning', [
                'data' => $data,
            ]);

            return [];
        } catch (\Throwable $e) {
            Log::error('❌ [UNIPLAY] inquiryDtu error', [
                'message' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * 🎫 Inquiry Voucher
     */
    public function inquiryVoucher(): array
    {
        try {
            if (empty($this->apiKey)) return [];

            $token = $this->getAccessToken();
            if (!$token) return [];

            $payload = [
                'api_key'   => $this->apiKey,
                'timestamp' => $this->timestamp(),
            ];

            $res  = $this->post('/inquiry-voucher', $payload, $token);
            $data = $res['json'] ?? [];

            if (($data['status'] ?? null) === "200") {
                return $data['list_voucher'] ?? [];
            }

            Log::warning('⚠️ [UNIPLAY] inquiryVoucher warning', [
                'data' => $data,
            ]);

            return [];
        } catch (\Throwable $e) {
            Log::error('❌ [UNIPLAY] inquiryVoucher error', [
                'message' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * 🧾 Inquiry Payment
     * Docs: /inquiry-payment
     */
    public function inquiryPayment(
        string $entitasId,
        string $denomId,
        ?string $userId = null,
        ?string $serverId = null
    ): array {
        try {
            if (empty($this->apiKey)) {
                return ['ok' => false, 'message' => 'API Key UniPlay kosong'];
            }

            $token = $this->getAccessToken();
            if (!$token) {
                return ['ok' => false, 'message' => 'Token UniPlay gagal dibuat'];
            }

            $payload = [
                'api_key'    => $this->apiKey,
                'timestamp'  => $this->timestamp(),
                'entitas_id' => $entitasId,
                'denom_id'   => $denomId,
            ];

            if (!empty($userId)) {
                $payload['user_id'] = $userId;
            }

            if (!empty($serverId)) {
                $payload['server_id'] = $serverId;
            }

            $res  = $this->post('/inquiry-payment', $payload, $token);
            $json = $res['json'] ?? [];

            if (($json['status'] ?? null) === "200") {
                return [
                    'ok'         => true,
                    'inquiry_id' => $json['inquiry_id'] ?? null,
                    'username'   => $json['inquiry_info']['username'] ?? null,
                    'json'       => $json,
                ];
            }

            return [
                'ok'      => false,
                'message' => $json['message'] ?? 'Inquiry payment gagal',
                'json'    => $json,
            ];
        } catch (\Throwable $e) {
            Log::error('❌ [UNIPLAY] inquiryPayment error', [
                'message' => $e->getMessage(),
            ]);
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * ✅ Confirm Payment
     * Docs: /confirm-payment
     */
    public function confirmPayment(string $inquiryId, string $pincode): array
    {
        try {
            if (empty($this->apiKey)) {
                return ['ok' => false, 'message' => 'API Key UniPlay kosong'];
            }

            $token = $this->getAccessToken();
            if (!$token) {
                return ['ok' => false, 'message' => 'Token UniPlay gagal dibuat'];
            }

            $payload = [
                'api_key'    => $this->apiKey,
                'timestamp'  => $this->timestamp(),
                'inquiry_id' => $inquiryId,
                'pincode'    => $pincode,
            ];

            $res  = $this->post('/confirm-payment', $payload, $token);
            $json = $res['json'] ?? [];

            if (($json['status'] ?? null) === "200") {
                return [
                    'ok'       => true,
                    'order_id' => $json['order_id'] ?? null,
                    'trx'      => $json['order_info'] ?? null,
                    'json'     => $json,
                ];
            }

            return [
                'ok'      => false,
                'message' => $json['message'] ?? 'Confirm payment gagal',
                'json'    => $json,
            ];
        } catch (\Throwable $e) {
            Log::error('❌ [UNIPLAY] confirmPayment error', [
                'message' => $e->getMessage(),
            ]);
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * ✅ Process Order UniPlay (OST)
     *
     * ✅ Mengikuti database kamu:
     * - products.entitas_id = entitas_id UniPlay (base64)
     * - products.code = denom_id UniPlay (base64)
     * - orders.code_product = denom_id UniPlay (base64)
     */
    public function process(Order $order): array
    {
        try {
            // Validasi PINCODE
            $pincode = Setting::where('key', 'uniplay.pincode')->value('value');
            if (empty($pincode)) {
                return ['success' => false, 'message' => 'PINCODE UniPlay belum diisi di settings'];
            }

            // ✅ denom_id diambil langsung dari order->code_product
            $denomId = trim((string) ($order->code_product ?? ''));

            if (empty($denomId)) {
                return ['success' => false, 'message' => 'code_product kosong (denom_id UniPlay tidak ada)'];
            }

            // ✅ ambil entitas_id dari tabel products berdasarkan denom_id
            $product = Product::where('provider', 'uniplay')
                ->where('code', $denomId)
                ->first();

            if (!$product) {
                return [
                    'success' => false,
                    'message' => 'Produk UniPlay tidak ditemukan untuk denom_id ini',
                ];
            }

            $entitasId = trim((string) ($product->entitas_id ?? ''));

            if (empty($entitasId)) {
                return ['success' => false, 'message' => 'entitas_id UniPlay kosong pada produk'];
            }

            // 1) Inquiry Payment
            $inq = $this->inquiryPayment(
                $entitasId,
                $denomId,
                $order->id_games,
                $order->server_games
            );

            if (!($inq['ok'] ?? false)) {
                return [
                    'success' => false,
                    'message' => 'UniPlay Inquiry gagal: ' . ($inq['message'] ?? 'Unknown error'),
                    'raw'     => $inq,
                ];
            }

            $inquiryId = $inq['inquiry_id'] ?? null;
            if (empty($inquiryId)) {
                return ['success' => false, 'message' => 'UniPlay inquiry_id tidak ditemukan'];
            }

            // Optional: update nickname dari UniPlay jika ada
            if (!empty($inq['username'])) {
                $order->update([
                    'nickname' => $inq['username'],
                ]);
            }

            // 2) Confirm Payment
            $cnf = $this->confirmPayment($inquiryId, $pincode);

            if (!($cnf['ok'] ?? false)) {
                return [
                    'success' => false,
                    'message' => 'UniPlay Confirm gagal: ' . ($cnf['message'] ?? 'Unknown error'),
                    'raw'     => $cnf,
                ];
            }

            $trx = $cnf['trx'] ?? [];
            $trxNumber = $trx['trx_number'] ?? null;
            $trxStatus = $trx['trx_status'] ?? null;

            // ✅ update order sukses
            $order->update([
                'buy_status'    => 'Sukses',
                'serial_number' => $trxNumber ?? $order->serial_number,
                'df_message'    => 'UniPlay: ' . ($trxStatus ?? 'done'),
            ]);

            return [
                'success' => true,
                'message' => 'UniPlay OST sukses diproses',
                'trx'     => $trx,
            ];
        } catch (\Throwable $e) {
            Log::error('❌ [UNIPLAY] process error', [
                'order_id' => $order->order_id ?? null,
                'message'  => $e->getMessage(),
            ]);

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
