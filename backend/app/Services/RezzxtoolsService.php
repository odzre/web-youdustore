<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RezzxtoolsService
{
    protected ?string $apiKey;
    protected string $baseUrl;
    protected float $exchangeRate;

    public function __construct()
    {
        $settings = Setting::pluck('value', 'key');
        $this->apiKey       = $settings['rezzxtools.api_key'] ?? null;
        $this->baseUrl      = rtrim($settings['rezzxtools.base_url'] ?? 'https://api.rezzxtools.com/api/x', '/');
        $this->exchangeRate = (float) ($settings['rezzxtools.exchange_rate'] ?? 16200);
    }

    /**
     * Beli key untuk sebuah order.
     * RezzxTools sinkron: key langsung dikembalikan pada response POST /keys.
     */
    public function process(Order $order): void
    {
        if (empty($this->apiKey)) {
            $this->handleFailed($order, 'Konfigurasi RezzxTools belum diatur (API Key kosong).');
            return;
        }

        $product = Product::where('code', $order->code_product)->first();

        if (!$product) {
            $this->handleFailed($order, 'Produk RezzxTools tidak ditemukan.');
            return;
        }

        $planId = (int) ($product->entitas_id ?? 0);

        if ($planId <= 0) {
            $this->handleFailed($order, 'Plan ID RezzxTools tidak valid pada produk.');
            return;
        }

        $qty = max(1, (int) ($order->quantity ?? 1));
        $ref = substr($order->order_id, 0, 64);

        try {
            $response = Http::withToken($this->apiKey)
                ->asJson()
                ->acceptJson()
                ->timeout(30)
                ->post($this->baseUrl . '/keys', [
                    'plan_id' => $planId,
                    'qty'     => $qty,
                    'ref'     => $ref,
                    'note'    => 'Order ' . $ref,
                ]);

            $json   = $response->json() ?? [];
            $status = $response->status();

            Log::info('📤 [REZZXTOOLS] Buy keys response', [
                'order_id' => $order->order_id,
                'plan_id'  => $planId,
                'qty'      => $qty,
                'ref'      => $ref,
                'status'   => $status,
                'result'   => $json,
            ]);

            if (($json['ok'] ?? false) === true) {
                $keys = $json['keys'] ?? [];

                $order->update([
                    'ref_id'        => $ref,
                    'serial_number' => implode("\n", $keys),
                    'buy_status'    => 'Sukses',
                    'df_message'    => 'RezzxTools order#' . ($json['order_id'] ?? '-')
                        . ' • ' . count($keys) . ' key(s)'
                        . ' • total ' . ($json['total_cents'] ?? '?') . ' cents'
                        . (!empty($json['replay']) ? ' (replay)' : ''),
                ]);

                Log::info('✅ [REZZXTOOLS] Keys delivered', [
                    'order_id' => $order->order_id,
                    'count'    => count($keys),
                    'replay'   => $json['replay'] ?? false,
                ]);

                return;
            }

            $this->handleApiError($order, $status, $json);
        } catch (\Throwable $e) {
            Log::error('❌ [REZZXTOOLS] Exception process ' . $order->order_id, [
                'error' => $e->getMessage(),
            ]);
            $this->handleFailed($order, 'Exception RezzxTools: ' . $e->getMessage());
        }
    }

    /**
     * Peta error code RezzxTools ke status order.
     */
    protected function handleApiError(Order $order, int $httpStatus, array $json): void
    {
        $code    = $json['error'] ?? 'UNKNOWN';
        $message = $this->errorMessage($code, $json);

        // Saldo habis → Pending agar bisa auto-retry setelah saldo diisi
        if ($code === 'INSUFFICIENT_BALANCE') {
            $order->update([
                'buy_status' => 'Pending',
                'df_message' => '[SALDO HABIS] ' . $message . ' — akan otomatis retry saat saldo terisi.',
            ]);
            Log::warning('⏳ [REZZXTOOLS] Saldo habis, order pending', ['order_id' => $order->order_id]);
            app(NotificationService::class)->notifyAdminOrderFailed($order);
            return;
        }

        // Rate limit → Pending (retry)
        if (in_array($code, ['HWID_LIMIT', 'TOO_MANY_ATTEMPTS'])) {
            $retry = isset($json['retry']) ? " (retry dalam {$json['retry']}s)" : '';
            $order->update([
                'buy_status' => 'Pending',
                'df_message' => '[RATE LIMIT] ' . $message . $retry,
            ]);
            Log::warning('⏳ [REZZXTOOLS] Rate limit, order pending', [
                'order_id' => $order->order_id,
                'code'     => $code,
            ]);
            app(NotificationService::class)->notifyAdminOrderFailed($order);
            return;
        }

        // Limit plan / harian → Gagal, perlu perhatian admin
        if (in_array($code, ['PLAN_LIMIT', 'DAILY_LIMIT'])) {
            $this->handleFailed($order, '[' . $code . '] ' . $message);
            return;
        }

        // Selainnya → Gagal
        $this->handleFailed($order, '[' . $code . '] ' . $message . ' (HTTP ' . $httpStatus . ')');
    }

    protected function errorMessage(string $code, array $json): string
    {
        return match ($code) {
            'UNAUTHORIZED'        => 'API Key salah/revoked atau akun suspend.',
            'API_DISABLED'        => 'API RezzxTools sedang dinonaktifkan untuk akun ini.',
            'IP_NOT_ALLOWED'      => 'IP server tidak diizinkan. Tambahkan ' . ($json['ip'] ?? 'IP server') . ' ke whitelist dashboard RezzxTools.',
            'BAD_QTY'             => 'Jumlah (qty) di luar batas.',
            'BAD_JSON'            => 'Body request tidak valid.',
            'PLAN_UNAVAILABLE'    => 'Plan tidak tersedia / nonaktif untuk akun ini.',
            'NOT_FOUND'           => 'Key bukan milik akun ini.',
            'INSUFFICIENT_BALANCE'=> 'Saldo tidak mencukupi (need ' . ($json['need'] ?? '?') . ', have ' . ($json['have'] ?? '?') . ' cents).',
            'PLAN_LIMIT'          => 'Limit plan tercapai (sisa ' . ($json['left'] ?? '?') . ').',
            'DAILY_LIMIT'         => 'Limit key harian tercapai (sisa ' . ($json['left'] ?? '?') . ').',
            'NOTHING_TO_RESET'    => 'Tidak ada device yang terikat pada key.',
            'STORE_CLOSED'        => 'Toko RezzxTools sedang tutup.',
            'NOT_ALLOWED'         => 'Reset device tidak diaktifkan untuk akun ini.',
            'HWID_LIMIT'          => 'Kuota reset device hari ini habis (reset besok).',
            'TOO_MANY_ATTEMPTS'   => 'Terlalu banyak permintaan. Tunggu lalu coba lagi.',
            default               => $json['message'] ?? 'Terjadi kesalahan pada RezzxTools.',
        };
    }

    /**
     * Ambil info akun (saldo, plans, reset device).
     */
    public function getAccount(): ?array
    {
        if (empty($this->apiKey)) {
            return null;
        }

        try {
            $response = Http::withToken($this->apiKey)->acceptJson()->timeout(20)->get($this->baseUrl . '/me');
            $json = $response->json() ?? [];

            if (($json['ok'] ?? false) === true) {
                return $json;
            }

            Log::warning('⚠️ [REZZXTOOLS] /me gagal', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::error('❌ [REZZXTOOLS] Exception /me', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Saldo terformat untuk widget dashboard.
     */
    public function getBalance(): ?string
    {
        if (empty($this->apiKey)) {
            return null;
        }

        return Cache::remember('rezzxtools_balance', now()->addMinutes(5), function () {
            $me = $this->getAccount();

            if (!$me) {
                return '❌ Gagal ambil saldo';
            }

            $cents = (int) ($me['balance_cents'] ?? 0);
            $usd   = $cents / 100;
            $idr   = $usd * $this->exchangeRate;

            return '$' . number_format($usd, 2) . ' (≈ Rp ' . number_format($idr, 0, ',', '.') . ')';
        });
    }

    /**
     * Daftar plan dari akun.
     */
    public function getPlans(): array
    {
        $me = $this->getAccount();
        return $me['plans'] ?? [];
    }

    /**
     * Reset (unbind) device dari sebuah key.
     * @return array{ok: bool, cleared?: int, device_resets?: array, error?: string, message?: string}
     */
    public function resetDevice(string $key): array
    {
        if (empty($this->apiKey)) {
            return ['ok' => false, 'error' => 'UNAUTHORIZED', 'message' => 'API Key RezzxTools belum diatur di Settings.'];
        }

        try {
            $response = Http::withToken($this->apiKey)
                ->asJson()
                ->acceptJson()
                ->timeout(20)
                ->post($this->baseUrl . '/keys/reset', [
                    'key' => trim($key),
                ]);

            $json = $response->json() ?? [];

            Log::info('🔑 [REZZXTOOLS RESET] Response', [
                'key'    => $key,
                'status' => $response->status(),
                'result' => $json,
                'user'   => auth()->user()->name ?? auth()->id(),
            ]);

            if (($json['ok'] ?? false) === true) {
                return $json;
            }

            $code = $json['error'] ?? 'UNKNOWN';
            return [
                'ok'      => false,
                'error'   => $code,
                'message' => $this->errorMessage($code, $json),
                'data'    => $json,
            ];
        } catch (\Throwable $e) {
            Log::error('❌ [REZZXTOOLS RESET] Exception', [
                'key'   => $key,
                'error' => $e->getMessage(),
            ]);
            return ['ok' => false, 'error' => 'EXCEPTION', 'message' => 'Gagal menghubungi server: ' . $e->getMessage()];
        }
    }

    protected function handleFailed(Order $order, string $message): void
    {
        $order->update([
            'buy_status' => 'Gagal',
            'df_message' => $message,
        ]);

        Log::warning('🔔 [REZZXTOOLS] Order gagal', [
            'order_id' => $order->order_id,
            'message'  => $message,
        ]);

        app(NotificationService::class)->notifyAdminOrderFailed($order);
    }
}
