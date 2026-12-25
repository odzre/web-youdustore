<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Fluorite Reseller API (https://api.fluorite.info/api/v1)
 * Auth: header X-API-Key
 *
 * Endpoint: /profile, /applications, /license/create, /license/list,
 *           /license/info, /license/reset-hwid, /ping
 */
class FluoriteService
{
    protected ?string $apiKey;
    protected string $baseUrl;

    public function __construct()
    {
        $settings = Setting::pluck('value', 'key');
        $this->apiKey = $settings['fluorite.api_key'] ?? null;
        $this->baseUrl = rtrim($settings['fluorite.base_url'] ?? 'https://api.fluorite.info/api/v1', '/');
    }

    protected function request(string $method, string $path, ?array $body = null)
    {
        $pending = Http::withHeaders([
            'X-API-Key' => (string) $this->apiKey,
            'Accept'    => 'application/json',
        ])->timeout(30);

        $url   = $this->baseUrl . $path;
        $method = strtoupper($method);

        if ($body !== null) {
            return $pending->asJson()->{$this->httpMethod($method)}($url, $body);
        }

        return $pending->{$this->httpMethod($method)}($url);
    }

    protected function httpMethod(string $method): string
    {
        return match (strtoupper($method)) {
            'POST'   => 'post',
            'PUT'    => 'put',
            'DELETE' => 'delete',
            default  => 'get',
        };
    }

    /**
     * Info akun reseller: username, credits, authorized_apps.
     */
    public function getProfile(): ?array
    {
        if (empty($this->apiKey)) {
            return null;
        }

        try {
            $res  = $this->request('GET', '/profile');
            $json = $res->json() ?? [];

            if ($res->successful() && isset($json['username'])) {
                return $json;
            }

            Log::warning('⚠️ [FLUORITE] /profile gagal', [
                'status' => $res->status(),
                'body'   => $res->body(),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::error('❌ [FLUORITE] Exception /profile', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Saldo kredit terformat untuk widget.
     */
    public function getBalance(): ?string
    {
        if (empty($this->apiKey)) {
            return null;
        }

        return Cache::remember('fluorite_balance', now()->addMinutes(5), function () {
            $profile = $this->getProfile();

            if (!$profile || !isset($profile['credits'])) {
                return '❌ Gagal ambil kredit';
            }

            $credits = (float) $profile['credits'];
            $formatted = (floor($credits) == $credits)
                ? number_format($credits, 0, ',', '.')
                : rtrim(rtrim(number_format($credits, 3, ',', '.'), '0'), ',');

            return $formatted . ' credits';
        });
    }

    /**
     * Daftar aplikasi yang diizinkan.
     */
    public function getApplications(): array
    {
        if (empty($this->apiKey)) {
            return [];
        }

        try {
            $res  = $this->request('GET', '/applications');
            $json = $res->json() ?? [];

            if ($res->successful() && is_array($json)) {
                return $json;
            }

            Log::warning('⚠️ [FLUORITE] /applications gagal', [
                'status' => $res->status(),
                'body'   => $res->body(),
            ]);

            return [];
        } catch (\Throwable $e) {
            Log::error('❌ [FLUORITE] Exception /applications', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Proses order: buat license key via POST /license/create.
     *
     * Catatan: API TIDAK punya idempotency key. Jangan retry otomatis
     * setelah request terkirim (bisa double-charge kredit).
     */
    public function process(Order $order): void
    {
        if (empty($this->apiKey)) {
            $this->handleFailed($order, 'Konfigurasi Fluorite belum diatur (API Key kosong).');
            return;
        }

        $product = Product::where('code', $order->code_product)->first();

        if (!$product) {
            $this->handleFailed($order, 'Produk Fluorite tidak ditemukan.');
            return;
        }

        [$appId, $durationDays] = $this->parseEntitas((string) $product->entitas_id);

        if (!$appId || !$durationDays) {
            $this->handleFailed($order, 'Entitas produk Fluorite tidak valid (format: app_id:duration_days).');
            return;
        }

        $qty = max(1, (int) ($order->quantity ?? 1));
        $totalBatches = (int) ceil($qty / 10);
        $allKeys = [];
        $creditsLeft = null;

        try {
            for ($i = 0; $i < $totalBatches; $i++) {
                $batchQty = min(10, $qty - ($i * 10));

                $res  = $this->request('POST', '/license/create', [
                    'app_id'        => $appId,
                    'duration_days' => $durationDays,
                    'amount'        => $batchQty,
                ]);
                $json = $res->json() ?? [];

                Log::info('📤 [FLUORITE] Create license response', [
                    'order_id' => $order->order_id,
                    'batch'    => ($i + 1) . '/' . $totalBatches,
                    'app_id'   => $appId,
                    'days'     => $durationDays,
                    'amount'   => $batchQty,
                    'status'   => $res->status(),
                    'result'   => $json,
                ]);

                if ($res->successful() && ($json['success'] ?? false) === true) {
                    $keys = $json['keys'] ?? [];
                    $allKeys = array_merge($allKeys, $keys);
                    $creditsLeft = $json['credits_remaining'] ?? $creditsLeft;
                    continue;
                }

                // Gagal di tengah batch: simpan key yang sudah didapat agar tidak hilang.
                if (!empty($allKeys)) {
                    $order->update(['serial_number' => implode("\n", $allKeys)]);
                }

                $this->handleApiError($order, $res->status(), $json, count($allKeys));
                return;
            }

            $order->update([
                'ref_id'        => substr($order->order_id, 0, 64),
                'serial_number' => implode("\n", $allKeys),
                'buy_status'    => 'Sukses',
                'df_message'    => 'Fluorite • ' . count($allKeys) . ' key(s)'
                    . ' • app ' . $appId . ' • ' . $durationDays . ' hari'
                    . ($creditsLeft !== null ? ' • sisa kredit ' . $creditsLeft : ''),
            ]);

            Log::info('✅ [FLUORITE] Licenses delivered', [
                'order_id' => $order->order_id,
                'count'    => count($allKeys),
            ]);
        } catch (\Throwable $e) {
            Log::error('❌ [FLUORITE] Exception process ' . $order->order_id, [
                'error' => $e->getMessage(),
            ]);

            // Tanpa idempotency: jangan auto-retry. Tandai pending agar admin cek manual.
            $order->update([
                'buy_status' => 'Pending',
                'df_message' => '[NO-IDEMPOTENCY] Exception Fluorite: ' . $e->getMessage()
                    . ' — cek manual di dashboard Fluorite sebelum retry (hindari double charge).',
            ]);

            app(NotificationService::class)->notifyAdminOrderFailed($order);
        }
    }

    /**
     * @return array{0:int,1:int} [app_id, duration_days]
     */
    protected function parseEntitas(string $entitas): array
    {
        $parts = array_map('trim', explode(':', $entitas));

        return [
            (int) ($parts[0] ?? 0),
            (int) ($parts[1] ?? 0),
        ];
    }

    protected function handleApiError(Order $order, int $httpStatus, array $json, int $delivered = 0): void
    {
        $message = $json['message'] ?? $json['error'] ?? $json['msg'] ?? 'Terjadi kesalahan pada Fluorite.';

        if ($delivered > 0) {
            $message .= " ({$delivered} key sudah didapat; sisanya gagal)";
        }

        // Rate limit / gangguan → Pending, retry MANUAL (tanpa idempotency).
        if (in_array($httpStatus, [429, 500, 502, 503, 504], true)) {
            $retryAfter = $json['retry_after'] ?? null;

            $order->update([
                'buy_status' => 'Pending',
                'df_message' => '[MANUAL RETRY] ' . $message
                    . ($retryAfter ? " (retry-after {$retryAfter}s)" : '')
                    . ' — cek manual di dashboard Fluorite sebelum retry (hindari double charge).',
            ]);

            Log::warning('⏳ [FLUORITE] Transien, order pending', [
                'order_id' => $order->order_id,
                'http'     => $httpStatus,
            ]);

            app(NotificationService::class)->notifyAdminOrderFailed($order);
            return;
        }

        $this->handleFailed($order, '[' . $httpStatus . '] ' . $message);
    }

    protected function handleFailed(Order $order, string $message): void
    {
        $order->update([
            'buy_status' => 'Gagal',
            'df_message' => $message,
        ]);

        Log::warning('🔔 [FLUORITE] Order gagal', [
            'order_id' => $order->order_id,
            'message'  => $message,
        ]);

        app(NotificationService::class)->notifyAdminOrderFailed($order);
    }

    /**
     * Reset device/HWID binding untuk sebuah license.
     * @return array{ok:bool,message?:string,data?:array}
     */
    public function resetDevice(string $key): array
    {
        if (empty($this->apiKey)) {
            return ['ok' => false, 'message' => 'API Key Fluorite belum diatur di Settings.'];
        }

        try {
            $res  = $this->request('POST', '/license/reset-hwid', ['key' => trim($key)]);
            $json = $res->json() ?? [];

            Log::info('🔑 [FLUORITE RESET] Response', [
                'key'    => $key,
                'status' => $res->status(),
                'result' => $json,
                'user'   => auth()->user()->name ?? auth()->id(),
            ]);

            if ($res->successful() && ($json['success'] ?? false) === true) {
                return ['ok' => true, 'message' => $json['msg'] ?? 'HWID reset berhasil.', 'data' => $json];
            }

            return [
                'ok'      => false,
                'message' => $json['message'] ?? $json['error'] ?? $json['msg'] ?? ('Gagal reset HWID (HTTP ' . $res->status() . ').'),
                'data'    => $json,
            ];
        } catch (\Throwable $e) {
            Log::error('❌ [FLUORITE RESET] Exception', ['key' => $key, 'error' => $e->getMessage()]);
            return ['ok' => false, 'message' => 'Gagal menghubungi server: ' . $e->getMessage()];
        }
    }

    /**
     * Info license (status, expiry, app).
     */
    public function licenseInfo(string $key): ?array
    {
        try {
            $res  = $this->request('POST', '/license/info', ['key' => trim($key)]);
            $json = $res->json() ?? [];

            return $res->successful() ? $json : null;
        } catch (\Throwable $e) {
            Log::error('❌ [FLUORITE INFO] Exception', ['key' => $key, 'error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Daftar license yang pernah diterbitkan.
     */
    public function listLicenses(array $query = []): ?array
    {
        try {
            $qs = $query ? ('?' . http_build_query($query)) : '';
            $res  = $this->request('GET', '/license/list' . $qs);
            $json = $res->json() ?? [];

            return $res->successful() ? $json : null;
        } catch (\Throwable $e) {
            Log::error('❌ [FLUORITE LIST] Exception', ['error' => $e->getMessage()]);
            return null;
        }
    }
}