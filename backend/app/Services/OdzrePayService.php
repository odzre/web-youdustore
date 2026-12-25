<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OdzrePayService
{
    protected string $baseUrl;
    protected ?string $apiKey;
    protected int $expiryMinutes;

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();

        $apiKeySetting = $settings['odzre_pay.api_key'] ?? null;
        $this->apiKey = is_string($apiKeySetting) ? trim(str_replace('"', '', $apiKeySetting)) : null;
        if ($this->apiKey === '') {
            $this->apiKey = null;
        }

        $baseUrlSetting = $settings['odzre_pay.base_url'] ?? null;
        $this->baseUrl = is_string($baseUrlSetting) && trim(str_replace('"', '', $baseUrlSetting)) !== ''
            ? rtrim(str_replace('"', '', trim($baseUrlSetting)), '/')
            : 'https://pay.odzreshop.id/api/v1';

        $expirySetting = $settings['odzre_pay.expiry_minutes'] ?? null;
        $this->expiryMinutes = max(5, min(1440, (int) ($expirySetting ?: 60)));
    }

    public function isConfigured(): bool
    {
        return !empty($this->apiKey);
    }

    public function callbackUrl(): string
    {
        return rtrim(url('/'), '/') . '/api/odzrepay/callback';
    }

    /**
     * Buat transaksi QRIS baru.
     *
     * @return array{success: bool, message?: string, data?: array}
     */
    public function createTransaction(string $orderId, int $amount, ?string $customerName = null, ?string $customerEmail = null, ?string $customerPhone = null, ?string $description = null): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'message' => 'API Key OdzrePay belum dikonfigurasi (odzre_pay.api_key).'];
        }

        $amount = (int) $amount;
        if ($amount < 100 || $amount > 50000000) {
            return ['success' => false, 'message' => 'Nominal di luar batas OdzrePay (Rp 100 - Rp 50.000.000).'];
        }

        $payload = [
            'amount' => $amount,
            'orderId' => $orderId,
            'expiryMinutes' => $this->expiryMinutes,
            'callbackUrl' => $this->callbackUrl(),
        ];

        if ($customerName !== null && $customerName !== '') {
            $payload['customerName'] = $customerName;
        }
        if ($customerEmail !== null && $customerEmail !== '') {
            $payload['customerEmail'] = $customerEmail;
        }
        if ($customerPhone !== null && $customerPhone !== '') {
            $payload['customerPhone'] = $customerPhone;
        }
        if ($description !== null && $description !== '') {
            $payload['description'] = mb_substr($description, 0, 200);
        }

        Log::info('[ODZREPAY] create request', ['order_id' => $orderId, 'amount' => $amount]);

        try {
            $response = Http::withHeaders([
                'X-API-Key' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(30)->post("{$this->baseUrl}/transaction/create", $payload);

            $json = $response->json();

            if (!is_array($json)) {
                Log::warning('[ODZREPAY] create invalid json', ['order_id' => $orderId, 'http' => $response->status()]);

                return ['success' => false, 'message' => 'Response OdzrePay tidak valid.'];
            }

            if ($response->status() === 429) {
                return ['success' => false, 'message' => 'OdzrePay rate limit tercapai, coba beberapa saat lagi.'];
            }

            if ($response->status() === 403 && (($json['error']['code'] ?? '') === 'SUBSCRIPTION_REQUIRED')) {
                return ['success' => false, 'message' => 'Langganan OdzrePay tidak aktif.'];
            }

            if (!$response->successful() || !($json['success'] ?? false)) {
                $message = $json['error']['message'] ?? $json['message'] ?? 'Gagal membuat transaksi OdzrePay.';
                Log::warning('[ODZREPAY] create failed', ['order_id' => $orderId, 'http' => $response->status(), 'error' => $json['error']['code'] ?? null, 'message' => $message]);

                return ['success' => false, 'message' => $message];
            }

            $data = $json['data'];

            Log::info('[ODZREPAY] create ok', ['order_id' => $orderId, 'odzre_order' => $data['order_id'] ?? null, 'amount' => $data['amount'] ?? null]);

            return [
                'success' => true,
                'data' => [
                    'payment_code' => $orderId,
                    'odzre_order_id' => $data['order_id'] ?? null,
                    'qr_string' => $data['qris_string'] ?? null,
                    'qr_url' => null,
                    'expired_time' => isset($data['expires_at'])
                        ? strtotime($data['expires_at'])
                        : strtotime("+{$this->expiryMinutes} minutes"),
                    'payment_name' => 'QRIS (OdzrePay)',
                    'instructions' => json_encode([
                        [
                            'title' => 'QRIS OdzrePay',
                            'steps' => [
                                'Buka aplikasi e-wallet / m-banking kamu (Gojek, OVO, DANA, ShopeePay, dll)',
                                'Scan QR Code yang tampil pada halaman invoice',
                                'Bayar sesuai nominal, transaksi otomatis terkonfirmasi ±10 detik setelah pembayaran',
                            ],
                            'qris_string' => $data['qris_string'] ?? null,
                            'qris_url' => null,
                            'nominal' => $data['amount'] ?? $amount,
                            'type' => 'odzre_pay',
                        ]
                    ]),
                    'fee' => 0,
                    'total_to_pay' => $data['amount'] ?? $amount,
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('[ODZREPAY] create exception', ['order_id' => $orderId, 'message' => $e->getMessage()]);

            return ['success' => false, 'message' => 'Gagal menghubungi OdzrePay: ' . $e->getMessage()];
        }
    }

    /**
     * Cek status transaksi. Status: pending|paid|expired|failed|refunded.
     *
     * @return array{success: bool, status?: string, message?: string, data?: array}
     */
    public function checkStatus(string $orderId): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'message' => 'API Key OdzrePay belum dikonfigurasi (odzre_pay.api_key).'];
        }

        try {
            $response = Http::withHeaders([
                'X-API-Key' => $this->apiKey,
            ])->timeout(30)->get("{$this->baseUrl}/transaction/status/{$orderId}");

            $json = $response->json();

            if (!is_array($json) || !($json['success'] ?? false)) {
                return ['success' => false, 'message' => $json['error']['message'] ?? 'Gagal cek status OdzrePay.'];
            }

            return [
                'success' => true,
                'status' => strtolower($json['data']['status'] ?? 'pending'),
                'data' => $json['data'],
            ];
        } catch (\Throwable $e) {
            Log::error('[ODZREPAY] checkStatus exception', ['order_id' => $orderId, 'message' => $e->getMessage()]);

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
