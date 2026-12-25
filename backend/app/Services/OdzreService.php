<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * OdzreService
 *
 * Service untuk membuat order QRIS dinamis via helper.odzre.my.id
 * Mendukung dua provider:
 *   - GoPay Merchant  → /api/v5/gopay/order-gomerchant
 *   - OrderKuota      → /api/v5/orderkouta/order-orkut
 *
 * Semua setting diambil dari tabel settings (Setting model).
 */
class OdzreService
{
    protected string $baseUrl = 'https://helper.odzre.my.id';

    // ─── GoPay Merchant settings ───────────────────────────────
    protected ?string $gopayApiKey;
    protected ?string $gopayQrisString;
    protected string  $gopayDigitMode;
    protected int     $gopayExpiredMinutes;

    // ─── OrderKuota settings ───────────────────────────────────
    protected ?string $orkutApiKey;
    protected ?string $orkutQrisString;
    protected string  $orkutDigitMode;
    protected int     $orkutExpiredMinutes;

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();

        $this->gopayApiKey          = $settings['gopay_merchant.apikey']          ?? null;
        $this->gopayQrisString      = $settings['gopay_merchant.qris_string']      ?? null;
        $this->gopayDigitMode       = $settings['gopay_merchant.digit_mode']       ?? 'random';
        $this->gopayExpiredMinutes  = (int) ($settings['gopay_merchant.expired_minutes'] ?? 30);

        $this->orkutApiKey          = $settings['orderkouta.apikey']               ?? null;
        $this->orkutQrisString      = $settings['orderkouta.qris_string']          ?? null;
        $this->orkutDigitMode       = $settings['orderkouta.digit_mode']           ?? 'random';
        $this->orkutExpiredMinutes  = (int) ($settings['orderkouta.expired_minutes'] ?? 30);
    }

    // =========================================================
    //  🟢 GOPAY MERCHANT — Buat Order
    // =========================================================

    public function createGopayOrder(string $orderId, int $amount): array
    {
        if (empty($this->gopayApiKey)) {
            return ['success' => false, 'message' => 'API Key GoPay Merchant belum dikonfigurasi.'];
        }
        if (empty($this->gopayQrisString)) {
            return ['success' => false, 'message' => 'Kode QRIS statis GoPay Merchant belum dikonfigurasi.'];
        }

        $uniqueAmount = $this->addUniqueDigits($amount, $this->gopayDigitMode);
        $webhookUrl   = url('/api/odzre/callback');

        $payload = [
            'nominal'          => $uniqueAmount,
            'code_qris'        => $this->gopayQrisString,
            'expired_minutes'  => $this->gopayExpiredMinutes,
            'webhook_url'      => $webhookUrl,
        ];

        Log::info("📤 [ODZRE-GOPAY] Kirim order [{$orderId}]", ['payload' => $payload]);

        try {
            $response = Http::withHeaders([
                'x-api-key'    => $this->gopayApiKey,
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/api/v5/gopay/order-gomerchant", $payload);

            $result = $response->json();

            Log::info("📥 [ODZRE-GOPAY] Response [{$orderId}]", ['result' => $result]);

            if (!($result['success'] ?? false)) {
                return ['success' => false, 'message' => $result['message'] ?? 'Gagal buat order GoPay Merchant.'];
            }

            $data = $result['data'];

            return [
                'success' => true,
                'data' => [
                    'payment_code'   => $data['reffid'],           // reffid disimpan sebagai payment_code
                    'qr_url'         => $data['qris_url'] ?? null,
                    'qr_string'      => $data['qris_string'] ?? null,
                    'expired_time'   => strtotime($data['expires_at'] ?? '+30 minutes'),
                    'payment_name'   => 'GoPay Merchant',
                    'instructions'   => [
                        'qris_url'    => $data['qris_url']    ?? null,
                        'qris_string' => $data['qris_string'] ?? null,
                        'reffid'      => $data['reffid'],
                        'nominal'     => $uniqueAmount,
                        'expires_at'  => $data['expires_at']  ?? null,
                        'type'        => 'gopay_merchant',
                    ],
                ],
            ];
        } catch (\Throwable $e) {
            Log::error("❌ [ODZRE-GOPAY] Exception [{$orderId}]: " . $e->getMessage());
            return ['success' => false, 'message' => 'Exception: ' . $e->getMessage()];
        }
    }

    // =========================================================
    //  🟢 ORDERKOUTA — Buat Order
    // =========================================================

    public function createOrderkoutaOrder(string $orderId, int $amount): array
    {
        if (empty($this->orkutApiKey)) {
            return ['success' => false, 'message' => 'API Key OrderKuota belum dikonfigurasi.'];
        }
        if (empty($this->orkutQrisString)) {
            return ['success' => false, 'message' => 'Kode QRIS statis OrderKuota belum dikonfigurasi.'];
        }

        $uniqueAmount = $this->addUniqueDigits($amount, $this->orkutDigitMode);
        $webhookUrl   = url('/api/odzre/callback');

        $payload = [
            'nominal'         => $uniqueAmount,
            'code_qris'       => $this->orkutQrisString,
            'expired_minutes' => $this->orkutExpiredMinutes,
            'webhook_url'     => $webhookUrl,
        ];

        Log::info("📤 [ODZRE-ORKUT] Kirim order [{$orderId}]", ['payload' => $payload]);

        try {
            $response = Http::withHeaders([
                'x-api-key'    => $this->orkutApiKey,
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/api/v5/orderkouta/order-orkut", $payload);

            $result = $response->json();

            Log::info("📥 [ODZRE-ORKUT] Response [{$orderId}]", ['result' => $result]);

            if (!($result['success'] ?? false)) {
                return ['success' => false, 'message' => $result['message'] ?? 'Gagal buat order OrderKuota.'];
            }

            $data = $result['data'];

            return [
                'success' => true,
                'data' => [
                    'payment_code'   => $data['reffid'],
                    'qr_url'         => $data['qris_url'] ?? null,
                    'qr_string'      => $data['qris_string'] ?? null,
                    'expired_time'   => strtotime($data['expires_at'] ?? '+30 minutes'),
                    'payment_name'   => 'OrderKuota',
                    'instructions'   => [
                        'qris_url'    => $data['qris_url']    ?? null,
                        'qris_string' => $data['qris_string'] ?? null,
                        'reffid'      => $data['reffid'],
                        'nominal'     => $uniqueAmount,
                        'expires_at'  => $data['expires_at']  ?? null,
                        'type'        => 'orderkouta',
                    ],
                ],
            ];
        } catch (\Throwable $e) {
            Log::error("❌ [ODZRE-ORKUT] Exception [{$orderId}]: " . $e->getMessage());
            return ['success' => false, 'message' => 'Exception: ' . $e->getMessage()];
        }
    }

    // =========================================================
    //  🔍 CEK STATUS — GoPay Merchant
    // =========================================================

    public function checkGopayStatus(string $reffid): array
    {
        try {
            $response = Http::withHeaders(['x-api-key' => $this->gopayApiKey])
                ->get("{$this->baseUrl}/api/v5/gopay/status-gomerchant", ['reffid' => $reffid]);

            $result = $response->json();

            if (!($result['success'] ?? false)) {
                return ['success' => false, 'message' => $result['message'] ?? 'Gagal cek status.'];
            }

            return [
                'success' => true,
                'status'  => strtoupper($result['data']['status'] ?? 'PENDING'),
                'data'    => $result['data'],
            ];
        } catch (\Throwable $e) {
            Log::error("❌ [ODZRE-GOPAY] checkStatus Exception [{$reffid}]: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    // =========================================================
    //  🔍 CEK STATUS — OrderKuota
    // =========================================================

    public function checkOrderkoutaStatus(string $reffid): array
    {
        try {
            $response = Http::withHeaders(['x-api-key' => $this->orkutApiKey])
                ->get("{$this->baseUrl}/api/v5/orderkouta/status-orkut", ['reffid' => $reffid]);

            $result = $response->json();

            if (!($result['success'] ?? false)) {
                return ['success' => false, 'message' => $result['message'] ?? 'Gagal cek status.'];
            }

            return [
                'success' => true,
                'status'  => strtoupper($result['data']['status'] ?? 'PENDING'),
                'data'    => $result['data'],
            ];
        } catch (\Throwable $e) {
            Log::error("❌ [ODZRE-ORKUT] checkStatus Exception [{$reffid}]: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    // =========================================================
    //  🔧 HELPER: Tambah Digit Unik ke Nominal
    // =========================================================

    /**
     * Menambahkan digit unik ke nominal agar setiap transaksi QRIS
     * bisa dibedakan meskipun QRIS statis tidak dinamis.
     *
     * @param int    $amount    Nominal asli
     * @param string $digitMode 'random' | '2' | '3' | '4'
     * @return int   Nominal baru (amount + suffix)
     */
    public function addUniqueDigits(int $amount, string $digitMode = 'random'): int
    {
        $suffix = match ($digitMode) {
            '2'     => rand(0, 99),
            '3'     => rand(0, 999),
            '4'     => rand(0, 9999),
            default => rand(0, 99),    // 'random' → 2 digit
        };

        return $amount + $suffix;
    }

    // =========================================================
    //  🔧 HELPER: Normalisasi Status
    // =========================================================

    /**
     * Normalisasi status dari Odzre ke format standar kita.
     * Menerima PAID/paid/PENDING/pending/EXPIRED/expired.
     */
    public static function normalizeStatus(string $rawStatus): string
    {
        return match (strtoupper(trim($rawStatus))) {
            'PAID'    => 'PAID',
            'EXPIRED' => 'EXPIRED',
            default   => 'PENDING',
        };
    }
}
