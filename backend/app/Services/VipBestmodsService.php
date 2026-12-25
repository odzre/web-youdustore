<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VipBestmodsService
{
    protected ?string $apiKey;
    protected ?string $secretKey;
    protected string $baseUrl;

    public function __construct()
    {
        $settings = Setting::pluck('value', 'key');
        $this->apiKey    = $settings['vipbestmods.api_key'] ?? null;
        $this->secretKey = $settings['vipbestmods.secret_key'] ?? null;
        $this->baseUrl   = rtrim($settings['vipbestmods.base_url'] ?? 'https://portalbm.my.id/api/reseller/v2', '/');
    }

    /**
     * Hitung signature HMAC.
     * canonical = METHOD\nPATH\nTIMESTAMP\nNONCE\nSHA256(body)
     * key HMAC  = SHA256(secret_key)
     */
    protected function signature(string $method, string $path, string $body, string $timestamp, string $nonce): string
    {
        $secretHash = hash('sha256', (string) $this->secretKey);
        $canonical  = $method . "\n" . $path . "\n" . $timestamp . "\n" . $nonce . "\n" . hash('sha256', $body);

        return hash_hmac('sha256', $canonical, $secretHash);
    }

    /**
     * Request ke API VipBestMods dengan signature.
     */
    protected function request(string $method, string $pathWithQuery, array $body = [], array $extraHeaders = [])
    {
        $bodyStr  = $body === [] ? '' : json_encode($body);
        $pathOnly = parse_url($this->baseUrl . $pathWithQuery, PHP_URL_PATH);
        $timestamp = (string) time();
        $nonce     = $this->uuid4();
        $signature = $this->signature(strtoupper($method), $pathOnly, $bodyStr, $timestamp, $nonce);

        $headers = array_merge([
            'x-api-key'    => (string) $this->apiKey,
            'x-timestamp'  => $timestamp,
            'x-nonce'      => $nonce,
            'x-signature'  => $signature,
            'Accept'       => 'application/json',
        ], $extraHeaders);

        $payload = Http::withHeaders($headers)->timeout(30);

        if ($bodyStr !== '') {
            $payload = $payload->withBody($bodyStr, 'application/json');
        }

        $method = strtoupper($method);

        return match ($method) {
            'GET'    => $payload->get($this->baseUrl . $pathWithQuery),
            'POST'   => $payload->post($this->baseUrl . $pathWithQuery),
            'PUT'    => $payload->put($this->baseUrl . $pathWithQuery),
            'DELETE' => $payload->delete($this->baseUrl . $pathWithQuery),
            default  => $payload->send($method, $this->baseUrl . $pathWithQuery),
        };
    }

    protected function uuid4(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    /**
     * Proses order: beli key dari VipBestMods lalu simpan ke serial_number.
     */
    public function process(Order $order): void
    {
        if (empty($this->apiKey) || empty($this->secretKey)) {
            $this->handleFailed($order, 'Konfigurasi VipBestMods belum diatur (API Key / Secret kosong).');
            return;
        }

        $product = Product::where('code', $order->code_product)->first();

        if (!$product) {
            $this->handleFailed($order, 'Produk VipBestMods tidak ditemukan.');
            return;
        }

        $itemId = (int) ($product->entitas_id ?? 0);

        if ($itemId <= 0) {
            $this->handleFailed($order, 'Item ID VipBestMods tidak valid pada produk.');
            return;
        }

        $qty = max(1, (int) ($order->quantity ?? 1));
        if ($qty > 5) {
            $qty = 5; // batas API: maks 5 key per pembelian
        }

        // Idempotency-Key = order_id (unik per order) → aman retry, tidak dobel
        $idempotencyKey = substr($order->order_id, 0, 64);

        try {
            $response = $this->request('POST', '/orders', [
                'product_item_id'    => $itemId,
                'quantity'           => $qty,
                'customer_reference' => $order->order_id,
            ], [
                'Content-Type'    => 'application/json',
                'Idempotency-Key' => $idempotencyKey,
            ]);

            $json   = $response->json() ?? [];
            $status = $response->status();

            Log::info('📤 [VIPBESTMODS] Buy order response', [
                'order_id' => $order->order_id,
                'item_id'  => $itemId,
                'qty'      => $qty,
                'status'   => $status,
                'result'   => $json,
            ]);

            if ($response->successful() && ($json['success'] ?? false) === true) {
                $data  = $json['data'] ?? [];
                $codes = $data['codes'] ?? [];

                $order->update([
                    'ref_id'        => (string) ($data['order_id'] ?? $order->order_id),
                    'serial_number' => implode("\n", $codes),
                    'buy_status'    => 'Sukses',
                    'df_message'    => 'VipBestMods order#' . ($data['order_id'] ?? '-')
                        . ' • ' . count($codes) . ' key(s)'
                        . ' • ' . ($data['fulfillment'] ?? '-'),
                ]);

                Log::info('✅ [VIPBESTMODS] Keys delivered', [
                    'order_id' => $order->order_id,
                    'count'    => count($codes),
                ]);

                return;
            }

            $this->handleApiError($order, $status, $json);
        } catch (\Throwable $e) {
            Log::error('❌ [VIPBESTMODS] Exception process ' . $order->order_id, [
                'error' => $e->getMessage(),
            ]);
            $this->handleFailed($order, 'Exception VipBestMods: ' . $e->getMessage());
        }
    }

    /**
     * Peta error code VipBestMods ke status order.
     */
    protected function handleApiError(Order $order, int $httpStatus, array $json): void
    {
        $code    = $json['code'] ?? 'UNKNOWN';
        $message = $json['message'] ?? 'Terjadi kesalahan pada VipBestMods.';

        // Saldo kurang → Pending untuk auto-retry setelah topup
        if ($code === 'INSUFFICIENT_BALANCE') {
            $order->update([
                'buy_status' => 'Pending',
                'df_message' => '[SALDO HABIS] ' . $message . ' — akan otomatis retry saat saldo terisi.',
            ]);
            Log::warning('⏳ [VIPBESTMODS] Saldo habis, order pending', ['order_id' => $order->order_id]);
            app(NotificationService::class)->notifyAdminOrderFailed($order);
            return;
        }

        // Supplier gangguan / rate limit → Pending (retry aman dengan Idempotency-Key sama)
        if (in_array($code, ['SUPPLIER_UNAVAILABLE', 'SERVER_ERROR', 'RATE_LIMITED', 'REQUEST_IN_PROGRESS'])) {
            $order->update([
                'buy_status' => 'Pending',
                'df_message' => '[' . $code . '] ' . $message . ' — akan otomatis retry.',
            ]);
            Log::warning('⏳ [VIPBESTMODS] Transien, order pending', [
                'order_id' => $order->order_id,
                'code'     => $code,
            ]);
            app(NotificationService::class)->notifyAdminOrderFailed($order);
            return;
        }

        // Selainnya → Gagal (saldo otomatis dikembalikan oleh server untuk transient; sisanya final)
        $this->handleFailed($order, '[' . $code . '] ' . $message . ' (HTTP ' . $httpStatus . ')');
    }

    /**
     * Ambil saldo terformat untuk widget.
     */
    public function getBalance(): ?string
    {
        if (empty($this->apiKey) || empty($this->secretKey)) {
            return null;
        }

        return Cache::remember('vipbestmods_balance', now()->addMinutes(5), function () {
            try {
                $response = $this->request('GET', '/balance');
                $json     = $response->json() ?? [];

                if (($json['success'] ?? false) === true && isset($json['data']['balance'])) {
                    $balance = (float) $json['data']['balance'];
                    return 'Rp ' . number_format($balance, 0, ',', '.');
                }

                Log::warning('⚠️ [VIPBESTMODS] Gagal ambil saldo', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);

                return '❌ ' . ($json['code'] ?? 'Gagal ambil saldo');
            } catch (\Throwable $e) {
                Log::error('❌ [VIPBESTMODS] Exception saldo', ['error' => $e->getMessage()]);
                return '❌ Error mengambil saldo';
            }
        });
    }

    /**
     * Daftar produk (untuk sinkronisasi). Cache internal di sisi provider 5 menit.
     */
    public function getProducts(): array
    {
        try {
            $response = $this->request('GET', '/products');
            $json     = $response->json() ?? [];

            if (($json['success'] ?? false) === true) {
                return $json['data'] ?? [];
            }

            Log::warning('⚠️ [VIPBESTMODS] Gagal ambil produk', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            return [];
        } catch (\Throwable $e) {
            Log::error('❌ [VIPBESTMODS] Exception produk', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Cek stok real-time untuk daftar item_id (maks 100).
     */
    public function getStock(array $itemIds): array
    {
        if (empty($itemIds)) {
            return [];
        }

        $itemIds = array_slice(array_map('intval', $itemIds), 0, 100);

        try {
            $response = $this->request('GET', '/stock?item_ids=' . implode(',', $itemIds));
            $json     = $response->json() ?? [];

            if (($json['success'] ?? false) === true) {
                return $json['data'] ?? [];
            }

            return [];
        } catch (\Throwable $e) {
            Log::error('❌ [VIPBESTMODS] Exception stok', ['error' => $e->getMessage()]);
            return [];
        }
    }

    protected function handleFailed(Order $order, string $message): void
    {
        $order->update([
            'buy_status' => 'Gagal',
            'df_message' => $message,
        ]);

        Log::warning('🔔 [VIPBESTMODS] Order gagal', [
            'order_id' => $order->order_id,
            'message'  => $message,
        ]);

        app(NotificationService::class)->notifyAdminOrderFailed($order);
    }
}
