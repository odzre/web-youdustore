<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GenspayService
{
    protected $apiKey;
    protected $baseUrl = 'https://genspay.my.id/api/v1';

    public function __construct()
    {
        $this->apiKey = Setting::where('key', 'genspay.api_key')->value('value');
    }

    /**
     * Buat transaksi baru di GensPay (QRIS atau USDT BSC).
     *
     * @param  string $orderId        Order ID / invoice number (unik, max 50 char)
     * @param  int    $finalPrice     Nominal dalam Rupiah (QRIS: 1.000-10.000.000, USDT: min ~339.252)
     * @param  string $paymentMethod  'qris' | 'usdt_bsc'
     * @return array  ['success' => bool, 'data' => [...], 'message' => string]
     */
    public function createTransaction($orderId, $finalPrice, $paymentMethod = 'qris')
    {
        if (empty($this->apiKey)) {
            return [
                'success' => false,
                'message' => 'GensPay API Key belum diatur (Settings → GENSPAY).',
            ];
        }

        $payload = [
            'amount'          => (int) $finalPrice,
            'order_id'        => $orderId,
            'payment_method'  => $paymentMethod,
        ];

        try {
            $response = Http::withHeaders([
                'X-API-Key'     => $this->apiKey,
                'Accept'        => 'application/json',
                'Content-Type'  => 'application/json',
            ])->post("{$this->baseUrl}/transaction/create", $payload);

            $json = $response->json();

            Log::info("GENSPAY Response [{$orderId}]:", $json ?? []);

            if (!($json['success'] ?? false)) {
                return [
                    'success' => false,
                    'message' => $json['error'] ?? 'Gagal membuat transaksi GensPay',
                ];
            }

            $data = $json['data'] ?? [];
            $fee = (float) ($data['fee'] ?? 0);

            if ($paymentMethod === 'usdt_bsc') {
                // USDT BSC: pembeli kirim USDT ke alamat wallet, jumlah tertera
                return [
                    'success' => true,
                    'data'    => [
                        'reference'    => $data['payment_id'] ?? null,
                        'payment_code' => $data['pay_address'] ?? null,
                        'fee'          => $fee,
                        'total_to_pay' => $data['amount'] ?? ($finalPrice + $fee),
                        'payment_name' => 'USDT BSC (GensPay)',
                        'expired_time' => isset($data['expiry_time'])
                            ? strtotime($data['expiry_time'])
                            : strtotime('+60 minutes'),
                        'instructions' => json_encode([
                            [
                                'title'       => 'USDT BSC (BEP20)',
                                'steps'       => [
                                    'Buka wallet crypto kamu (Trust Wallet, MetaMask, dll)',
                                    'Kirim TEPAT ' . ($data['pay_amount'] ?? '-') . ' USDT (BEP20) ke alamat di atas',
                                    'PASTIKAN memakai jaringan BSC (BEP20), bukan jaringan lain',
                                    'Setelah dikirim, tunggu konfirmasi jaringan (±1-3 menit)',
                                ],
                                'pay_address'  => $data['pay_address'] ?? null,
                                'pay_amount'   => $data['pay_amount'] ?? null,
                                'pay_currency' => $data['pay_currency'] ?? 'USDTBSC',
                                'payment_id'   => $data['payment_id'] ?? null,
                            ]
                        ]),
                    ],
                ];
            }

            // QRIS: qr_string dirender menjadi QR code oleh frontend
            return [
                'success' => true,
                'data'    => [
                    'reference'    => $data['order_id'] ?? $orderId,
                    'payment_code' => $data['qr_string'] ?? null,
                    'fee'          => $fee,
                    'total_to_pay' => $data['amount'] ?? ($finalPrice + $fee),
                    'payment_name' => 'QRIS (GensPay)',
                    'expired_time' => isset($data['expiry_time'])
                        ? strtotime($data['expiry_time'])
                        : strtotime('+60 minutes'),
                    'instructions' => json_encode([
                        [
                            'title' => 'QRIS GensPay',
                            'steps' => [
                                'Buka aplikasi e-wallet / m-banking kamu (Gojek, OVO, DANA, dll)',
                                'Scan QR Code yang tampil pada halaman invoice',
                                'Bayar sesuai nominal, transaksi otomatis terkonfirmasi',
                            ],
                        ]
                    ]),
                ],
            ];
        } catch (\Exception $e) {
            Log::error("GENSPAY Order Error [{$orderId}]: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal membuat transaksi GensPay: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Cek status transaksi di GensPay.
     * Endpoint membutuhkan X-Timestamp + X-Signature (HMAC-SHA256 dari "order_id:timestamp").
     */
    public function checkStatus(string $orderId): ?array
    {
        if (empty($this->apiKey)) {
            return null;
        }

        try {
            $timestamp = time();
            $signature = hash_hmac('sha256', "{$orderId}:{$timestamp}", $this->apiKey);

            $response = Http::withHeaders([
                'X-API-Key'    => $this->apiKey,
                'X-Timestamp'  => $timestamp,
                'X-Signature'  => $signature,
                'Accept'       => 'application/json',
            ])->get("{$this->baseUrl}/transaction/{$orderId}/status");

            return $response->json();
        } catch (\Exception $e) {
            Log::error("GENSPAY Status Error [{$orderId}]: " . $e->getMessage());
            return null;
        }
    }
}
