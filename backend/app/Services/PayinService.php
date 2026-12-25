<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PayinService
{
    protected $apiKey;
    protected $baseUrl = 'https://api.payin.biz.id/api/v2';

    public function __construct()
    {
        $this->apiKey = Setting::where('key', 'payin.api_key')->value('value');
    }

    /**
     * Buat transaksi QRIS baru di PAYIN.
     *
     * @param  string  $orderId       Order ID / invoice number
     * @param  int     $finalPrice    Nominal yang ingin diterima (fee ditambah otomatis oleh PAYIN)
     * @param  int     $expiredMinutes  Masa berlaku QR dalam menit (1-1440, default 30)
     * @return array   ['success' => bool, 'data' => [...], 'message' => string]
     */
    public function createTransaction($orderId, $finalPrice, $expiredMinutes = 30)
    {
        $payload = [
            'amount'          => (int) $finalPrice,
            'payment_method'  => 'qris',
            'expired_minutes' => $expiredMinutes,
        ];

        try {
            $response = Http::withHeaders([
                'X-API-KEY'    => $this->apiKey,
                'Accept'       => 'application/json',
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/create-transaksi", $payload);

            $json = $response->json();

            Log::info("PAYIN Response [{$orderId}]:", $json ?? []);

            if (!($json['success'] ?? false)) {
                return [
                    'success' => false,
                    'message' => $json['message'] ?? 'Gagal membuat transaksi PAYIN',
                ];
            }

            $data = $json['data'] ?? [];

            // Map response ke format standar yang dikenali OrderController/DepositController
            $fee = (float) ($data['fee'] ?? 0);
            $reference = $data['reference'] ?? null;

            return [
                'success' => true,
                'data'    => [
                    'reference'    => $reference,
                    // Gunakan qr_url (gambar QR dari server PAYIN) langsung
                    'payment_code' => $data['qr_url'] ?? $data['qr_content'] ?? null,
                    'fee'          => $fee,
                    'total_to_pay' => $data['total_to_pay'] ?? ($finalPrice + $fee),
                    'payment_name' => 'QRIS (PAYIN)',
                    'expired_time' => isset($data['expired_at'])
                        ? strtotime($data['expired_at'])
                        : strtotime("+{$expiredMinutes} minutes"),
                    // Simpan reference + qr_content di instructions untuk callback matching & fallback
                    'instructions' => json_encode([
                        [
                            'title'           => 'PAYIN',
                            'steps'           => ['Scan QR Code untuk melakukan pembayaran'],
                            'payin_reference' => $reference,
                            'qr_content'      => $data['qr_content'] ?? null,
                            'qr_url'          => $data['qr_url'] ?? null,
                        ]
                    ]),
                ],
            ];
        } catch (\Exception $e) {
            Log::error("PAYIN Error [{$orderId}]: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'PAYIN Error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Cek status transaksi di PAYIN.
     *
     * @param  string  $reference  Reference ID dari PAYIN
     * @return array
     */
    public function checkStatus($reference)
    {
        try {
            $response = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
                'Accept'    => 'application/json',
            ])->get("{$this->baseUrl}/cek-status", [
                'reference' => $reference,
            ]);

            $json = $response->json();

            Log::info("PAYIN Check Status [{$reference}]:", $json ?? []);

            return $json ?? ['success' => false, 'message' => 'Empty response'];
        } catch (\Exception $e) {
            Log::error("PAYIN Check Status Error [{$reference}]: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Simulasi fee & total bayar sebelum membuat transaksi.
     *
     * @param  int  $amount  Nominal yang ingin disimulasikan
     * @return array
     */
    public function feeQuote($amount)
    {
        try {
            $response = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
                'Accept'    => 'application/json',
            ])->get("{$this->baseUrl}/fee-quote", [
                'amount' => (int) $amount,
            ]);

            $json = $response->json();

            return $json ?? ['success' => false, 'message' => 'Empty response'];
        } catch (\Exception $e) {
            Log::error("PAYIN Fee Quote Error: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
