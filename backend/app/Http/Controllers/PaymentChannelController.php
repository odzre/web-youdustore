<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\PaymentMethod;
use App\Models\Setting;

class PaymentChannelController extends Controller
{
    public function fetchChannels($provider = 'tripay')
    {
        if ($provider === 'tripay') {
            return $this->fetchFromTripay();
        } elseif ($provider === 'duitku') {
            return $this->fetchFromDuitku();
        } elseif ($provider === 'tokopay') {
            return $this->fetchFromTokopay();
        } elseif ($provider === 'ipaymu') {
            return $this->fetchFromIpaymu();
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Provider tidak dikenal.'
            ], 400);
        }
    }


    public function fetchTripayChannels()
    {
        return $this->fetchFromTripay();
    }



    public function fetchDuitkuChannels()
    {
        return $this->fetchFromDuitku();
    }

    public function fetchTokopayChannels()
    {
        return $this->fetchFromTokopay();
    }

    protected function fetchFromTripay()
    {
        $settings = Setting::all()->pluck('value', 'key');

        $apiKey = $settings['tripay.apikey'] ?? null;
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $apiKey,
        ])->get('https://tripay.co.id/api/merchant/payment-channel');

        if ($response->successful()) {
            $channels = $response->json()['data'] ?? [];

            foreach ($channels as $channel) {
                PaymentMethod::updateOrCreate(
                    ['code' => $channel['code']],
                    [
                        'name' => $channel['name'],
                        'group' => $channel['group'],
                        'type' => $channel['type'],
                        'fee' => $channel['total_fee']['flat'] ?? 0,
                        'fee_percent' => $channel['total_fee']['percent'] ?? 0,
                        'minimum_amount' => $channel['minimum_amount'] ?? 0,
                        'maximum_amount' => $channel['maximum_amount'] ?? null,
                        'provider' => 'tripay',
                        'status' => $channel['active'] ?? 0,
                    ]
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Tripay payment channels updated successfully.'
            ]);
        }

        $errorMessage = $response->json()['message'] ?? 'Unknown error';
        Log::error('Tripay fetch error: ' . $errorMessage);

        return response()->json([
            'success' => false,
            'message' => $errorMessage
        ], 400);
    }

    protected function fetchFromTokopay()
    {
        $channels = [
            // --- Virtual Account ---
            ['code' => 'BRIVA', 'name' => 'BRI VA', 'fee' => 3000, 'fee_percent' => 0, 'minimum_amount' => 10000, 'maximum_amount' => 10000000, 'type' => 'Virtual Account', 'group' => 'Virtual Account', 'status' => 1],
            ['code' => 'BCAVA', 'name' => 'BCA VA', 'fee' => 4200, 'fee_percent' => 0, 'minimum_amount' => 15000, 'maximum_amount' => 10000000, 'type' => 'Virtual Account', 'group' => 'Virtual Account', 'status' => 1],
            ['code' => 'BNIVA', 'name' => 'BNI VA', 'fee' => 3500, 'fee_percent' => 0, 'minimum_amount' => 10000, 'maximum_amount' => 50000000, 'type' => 'Virtual Account', 'group' => 'Virtual Account', 'status' => 1],
            ['code' => 'MANDIRIVA', 'name' => 'Mandiri VA', 'fee' => 3500, 'fee_percent' => 0, 'minimum_amount' => 10000, 'maximum_amount' => 50000000, 'type' => 'Virtual Account', 'group' => 'Virtual Account', 'status' => 1],
            ['code' => 'PERMATAVA', 'name' => 'Permata VA', 'fee' => 2000, 'fee_percent' => 0, 'minimum_amount' => 10000, 'maximum_amount' => 50000000, 'type' => 'Virtual Account', 'group' => 'Virtual Account', 'status' => 1],
            ['code' => 'CIMBVA', 'name' => 'CIMB VA', 'fee' => 2500, 'fee_percent' => 0, 'minimum_amount' => 10000, 'maximum_amount' => 50000000, 'type' => 'Virtual Account', 'group' => 'Virtual Account', 'status' => 1],
            ['code' => 'DANAMONVA', 'name' => 'Danamon VA', 'fee' => 2500, 'fee_percent' => 0, 'minimum_amount' => 10000, 'maximum_amount' => 50000000, 'type' => 'Virtual Account', 'group' => 'Virtual Account', 'status' => 1],
            ['code' => 'BSIVA', 'name' => 'BSI VA', 'fee' => 3500, 'fee_percent' => 0, 'minimum_amount' => 10000, 'maximum_amount' => 2000000, 'type' => 'Virtual Account', 'group' => 'Virtual Account', 'status' => 1],
            ['code' => 'BNCVA', 'name' => 'BNC (Neo) VA', 'fee' => 3000, 'fee_percent' => 0, 'minimum_amount' => 10000, 'maximum_amount' => 50000000, 'type' => 'Virtual Account', 'group' => 'Virtual Account', 'status' => 1],
            ['code' => 'PERMATAVAA', 'name' => 'Permata VA A', 'fee' => 3000, 'fee_percent' => 0, 'minimum_amount' => 1000, 'maximum_amount' => 1000000, 'type' => 'Virtual Account', 'group' => 'Virtual Account', 'status' => 1],

            // --- E-Wallet ---
            ['code' => 'SHOPEEPAY', 'name' => 'ShopeePay', 'fee' => 0, 'fee_percent' => 2.5, 'minimum_amount' => 100, 'maximum_amount' => 2000000, 'type' => 'E-Wallet', 'group' => 'E-Wallet', 'status' => 1],
            ['code' => 'GOPAY', 'name' => 'Gopay', 'fee' => 0, 'fee_percent' => 3.0, 'minimum_amount' => 10, 'maximum_amount' => 2000000, 'type' => 'E-Wallet', 'group' => 'E-Wallet', 'status' => 1],
            ['code' => 'DANA', 'name' => 'DANA', 'fee' => 0, 'fee_percent' => 2.5, 'minimum_amount' => 10, 'maximum_amount' => 50000000, 'type' => 'E-Wallet', 'group' => 'E-Wallet', 'status' => 1],
            ['code' => 'LINKAJA', 'name' => 'LinkAja', 'fee' => 0, 'fee_percent' => 3.0, 'minimum_amount' => 10, 'maximum_amount' => 2000000, 'type' => 'E-Wallet', 'group' => 'E-Wallet', 'status' => 1],
            ['code' => 'VIRGO', 'name' => 'Virgo', 'fee' => 0, 'fee_percent' => 2.0, 'minimum_amount' => 1000, 'maximum_amount' => 10000000, 'type' => 'E-Wallet', 'group' => 'E-Wallet', 'status' => 1],
            ['code' => 'ASTRAPAY', 'name' => 'AstraPay', 'fee' => 0, 'fee_percent' => 2.5, 'minimum_amount' => 100, 'maximum_amount' => 10000000, 'type' => 'E-Wallet', 'group' => 'E-Wallet', 'status' => 1],
            ['code' => 'OVOPUSH', 'name' => 'OVO', 'fee' => 0, 'fee_percent' => 2.5, 'minimum_amount' => 100, 'maximum_amount' => 10000000, 'type' => 'E-Wallet', 'group' => 'E-Wallet', 'status' => 1],
            ['code' => 'DANA_REALTIME', 'name' => 'DANA Realtime', 'fee' => 0, 'fee_percent' => 3.2, 'minimum_amount' => 10, 'maximum_amount' => 50000000, 'type' => 'E-Wallet', 'group' => 'E-Wallet', 'status' => 1],
            ['code' => 'SHOPEEPAY_REALTIME', 'name' => 'ShopeePay Realtime', 'fee' => 0, 'fee_percent' => 3.0, 'minimum_amount' => 100, 'maximum_amount' => 2000000, 'type' => 'E-Wallet', 'group' => 'E-Wallet', 'status' => 1],

            // --- QRIS ---
            ['code' => 'QRIS', 'name' => 'QRIS', 'fee' => 100, 'fee_percent' => 0.7, 'minimum_amount' => 100, 'maximum_amount' => 15000000, 'type' => 'QRIS', 'group' => 'QRIS', 'status' => 1],
            ['code' => 'QRISREALTIME', 'name' => 'QRIS Realtime', 'fee' => 0, 'fee_percent' => 1.7, 'minimum_amount' => 100, 'maximum_amount' => 10000000, 'type' => 'QRIS', 'group' => 'QRIS', 'status' => 1],
            ['code' => 'QRIS_CUSTOM', 'name' => 'QRIS Custom Name', 'fee' => 250, 'fee_percent' => 0.7, 'minimum_amount' => 100, 'maximum_amount' => 15000000, 'type' => 'QRIS', 'group' => 'QRIS', 'status' => 1],

            // --- Retail ---
            ['code' => 'ALFAMART', 'name' => 'Alfamart', 'fee' => 3000, 'fee_percent' => 0, 'minimum_amount' => 10000, 'maximum_amount' => 2000000, 'type' => 'Retail', 'group' => 'Retail', 'status' => 1],
            ['code' => 'INDOMARET', 'name' => 'Indomaret', 'fee' => 3000, 'fee_percent' => 0, 'minimum_amount' => 10000, 'maximum_amount' => 2000000, 'type' => 'Retail', 'group' => 'Retail', 'status' => 1],

            // --- Pulsa ---
            ['code' => 'TELKOMSEL', 'name' => 'Telkomsel Pulsa', 'fee' => 0, 'fee_percent' => 32.0, 'minimum_amount' => 5000, 'maximum_amount' => 1000000, 'type' => 'Pulsa', 'group' => 'Pulsa', 'status' => 1],
            ['code' => 'AXIS', 'name' => 'Axis Pulsa', 'fee' => 0, 'fee_percent' => 25.0, 'minimum_amount' => 2000, 'maximum_amount' => 2000000, 'type' => 'Pulsa', 'group' => 'Pulsa', 'status' => 1],
            ['code' => 'XL', 'name' => 'XL Pulsa', 'fee' => 0, 'fee_percent' => 25.0, 'minimum_amount' => 2000, 'maximum_amount' => 2000000, 'type' => 'Pulsa', 'group' => 'Pulsa', 'status' => 1],
            ['code' => 'TRI', 'name' => 'Tri Pulsa', 'fee' => 0, 'fee_percent' => 25.0, 'minimum_amount' => 1000, 'maximum_amount' => 200000, 'type' => 'Pulsa', 'group' => 'Pulsa', 'status' => 1],
            ['code' => 'SMARTFREN', 'name' => 'Smartfren Pulsa', 'fee' => 0, 'fee_percent' => 25.0, 'minimum_amount' => 5000, 'maximum_amount' => 1000000, 'type' => 'Pulsa', 'group' => 'Pulsa', 'status' => 1],
        ];

        foreach ($channels as $channel) {
            PaymentMethod::updateOrCreate(
                ['code' => $channel['code'], 'provider' => 'tokopay'],
                [
                    'name' => $channel['name'],
                    'type' => $channel['type'],
                    'group' => $channel['group'],
                    'fee' => $channel['fee'],
                    'fee_percent' => $channel['fee_percent'],
                    'minimum_amount' => $channel['minimum_amount'],
                    'maximum_amount' => $channel['maximum_amount'],
                    'status' => $channel['status'],

                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Tokopay payment channels disimpan.'
        ]);
    }

    protected function fetchFromIpaymu()
    {
        try {
            $settings = Setting::pluck('value', 'key');
            $va = $settings['ipaymu.va'] ?? '0000002277113307';
            $apiKey = $settings['ipaymu.api_key'] ?? 'SANDBOXC6814D00-6702-4F3B-A6A2-1B203FB1651F';
            $env = $settings['ipaymu.environment'] ?? 'sandbox';

            $baseUrl = $env === 'production'
                ? 'https://my.ipaymu.com/api/v2'
                : 'https://sandbox.ipaymu.com/api/v2';

            // === 🧾 Signature sesuai dokumentasi iPaymu (GET)
            $body = ['account' => $va];
            $jsonBody = json_encode($body, JSON_UNESCAPED_SLASHES);
            $bodyHash = strtolower(hash('sha256', $jsonBody));
            $stringToSign = "GET:$va:$bodyHash:$apiKey";
            $signature = hash_hmac('sha256', $stringToSign, $apiKey);
            $timestamp = gmdate('YmdHis');

            // === 🔹 Request GET ke payment-channels
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'va' => $va,
                'signature' => $signature,
                'timestamp' => $timestamp,
            ])->get("$baseUrl/payment-channels", $body);

            $result = $response->json();
            Log::info('[IPAYMU FETCH]', ['res' => $result]);

            // === 🔹 Validasi respons
            if (($result['Status'] ?? 0) !== 200) {
                return response()->json([
                    'success' => false,
                    'message' => $result['Message'] ?? 'Gagal mengambil data channel iPaymu.',
                ], 400);
            }

            $data = $result['Data'] ?? [];
            $count = 0;

            foreach ($data as $category) {
                $group = $category['Name'] ?? 'iPaymu';
                if (!isset($category['Channels']) || !is_array($category['Channels'])) {
                    continue;
                }

                foreach ($category['Channels'] as $channel) {
                    $feeFlat = 0;
                    $feePercent = 0;

                    if (($channel['TransactionFee']['ActualFeeType'] ?? '') === 'FLAT') {
                        $feeFlat = $channel['TransactionFee']['ActualFee'] ?? 0;
                    } elseif (($channel['TransactionFee']['ActualFeeType'] ?? '') === 'PERCENT') {
                        $feePercent = $channel['TransactionFee']['ActualFee'] ?? 0;
                    }

                    PaymentMethod::updateOrCreate(
                        ['code' => $channel['Code'], 'provider' => 'ipaymu'],
                        [
                            'name'           => $channel['Name'] ?? 'Unnamed',
                            'group'          => $group,
                            'type'           => $category['Description'] ?? $group,
                            'fee'            => $feeFlat,
                            'fee_percent'    => $feePercent,
                            'minimum_amount' => 1000,
                            'maximum_amount' => 50000000,
                            'status'         => ($channel['FeatureStatus'] ?? '') === 'active' ? 1 : 0,
                            'images'         => $channel['Logo'] ?? null,
                        ]
                    );
                    $count++;
                }
            }

            return response()->json([
                'success' => true,
                'message' => "iPaymu payment channels berhasil disimpan ({$count} channel)."
            ]);
        } catch (\Throwable $e) {
            Log::error('[IPAYMU FETCH ERROR]', ['msg' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data channel iPaymu.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }





    protected function fetchFromDuitku()
    {
        $settings = Setting::pluck('value', 'key')->toArray();

        $merchantCode = $settings['duitku.merchant'] ?? null;
        $apiKey       = $settings['duitku.apikey'] ?? null;

        if (!$merchantCode || !$apiKey) {
            return response()->json([
                'success' => false,
                'message' => 'API Key atau Merchant Code Duitku tidak ditemukan.'
            ], 400);
        }

        date_default_timezone_set('Asia/Jakarta');
        $datetime = date('Y-m-d H:i:s');
        $amount   = 10000;
        $signature = hash('sha256', $merchantCode . $amount . $datetime . $apiKey);

        $payload = [
            'merchantcode' => $merchantCode,
            'amount'       => $amount,
            'datetime'     => $datetime,
            'signature'    => $signature,
        ];

        $url = 'https://passport.duitku.com/webapi/api/merchant/paymentmethod/getpaymentmethod';

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json'
            ])->post($url, $payload);

            $responseData = $response->json();

            if (($responseData['responseCode'] ?? null) === '00') {
                $channels = $responseData['paymentFee'] ?? [];

                // ✅ Default fee berdasarkan daftar resmi Duitku
                $defaultFees = [
                    // 🔹 Virtual Account
                    'AG' => ['flat' => 1500, 'percent' => 0], // Artha Graha
                    'A1' => ['flat' => 3000, 'percent' => 0], // ATM Bersama
                    'NC' => ['flat' => 3000, 'percent' => 0], // Bank Neo Commerce
                    'I1' => ['flat' => 3000, 'percent' => 0], // BNI
                    'BR' => ['flat' => 3000, 'percent' => 0], // BRI
                    'BV' => ['flat' => 3000, 'percent' => 0], // BSI
                    'B1' => ['flat' => 3000, 'percent' => 0], // CIMB Niaga
                    'DM' => ['flat' => 3000, 'percent' => 0], // Danamon
                    'M2' => ['flat' => 4000, 'percent' => 0], // Mandiri
                    'VA' => ['flat' => 3000, 'percent' => 0], // Maybank
                    'BT' => ['flat' => 3000, 'percent' => 0], // Permata
                    'S1' => ['flat' => 1500, 'percent' => 0], // Sampoerna
                    'BC' => ['flat' => 3000, 'percent' => 0], // BCA
                    'A1' => ['flat' => 3000, 'percent' => 0], // ATM Bersama

                    // 🔹 QRIS
                    'SP' => ['flat' => 0, 'percent' => 0.7], // ShopeePay QRIS
                    'NQ' => ['flat' => 0, 'percent' => 0.7], // NOBU QRIS
                    'GQ' => ['flat' => 0, 'percent' => 0.7],
                    'SQ' => ['flat' => 0, 'percent' => 0.7],
                    'DQ' => ['flat' => 0, 'percent' => 0.7],

                    // 🔹 E-Wallet
                    'SA' => ['flat' => 0, 'percent' => 4.0],  // ShopeePay Apps
                    'DA' => ['flat' => 0, 'percent' => 1.67], // DANA
                    'LF' => ['flat' => 0, 'percent' => 1.67], // LinkAja Fixed
                    'LA' => ['flat' => 0, 'percent' => 1.67], // LinkAja Percentage
                    'OV' => ['flat' => 0, 'percent' => 1.5],  // OVO
                    'SL' => ['flat' => 0, 'percent' => 1.5],  // ShopeePay Account Link
                    'OL' => ['flat' => 0, 'percent' => 1.5],  // OVO Link
                    'JP' => ['flat' => 0, 'percent' => 1.5],  // JeniusPay

                    // 🔹 Retail
                    'FT' => ['flat' => 2500, 'percent' => 0], // Pegadaian / Alfamart / Pos
                    'IR' => ['flat' => 2500, 'percent' => 0], // Indomaret

                    // 🔹 Credit Card
                    'VC' => ['flat' => 0, 'percent' => 0], // Visa / Master / JCB
                ];

                // ✅ Map grup sesuai jenis channel
                $groupMap = [
                    'VC' => 'Credit Card',
                    'AG' => 'Virtual Account',
                    'A1' => 'Virtual Account',
                    'NC' => 'Virtual Account',
                    'I1' => 'Virtual Account',
                    'BR' => 'Virtual Account',
                    'BV' => 'Virtual Account',
                    'B1' => 'Virtual Account',
                    'DM' => 'Virtual Account',
                    'M2' => 'Virtual Account',
                    'VA' => 'Virtual Account',
                    'BT' => 'Virtual Account',
                    'S1' => 'Virtual Account',
                    'BC' => 'Virtual Account',
                    'SP' => 'QRIS',
                    'NQ' => 'QRIS',
                    'GQ' => 'QRIS',
                    'SQ' => 'QRIS',
                    'DQ' => 'QRIS',
                    'SA' => 'E-Wallet',
                    'DA' => 'E-Wallet',
                    'LF' => 'E-Wallet',
                    'LA' => 'E-Wallet',
                    'OV' => 'E-Wallet',
                    'SL' => 'E-Wallet',
                    'OL' => 'E-Wallet',
                    'JP' => 'E-Wallet',
                    'FT' => 'Ritel',
                    'IR' => 'Ritel',
                ];

                foreach ($channels as $channel) {
                    $code = $channel['paymentMethod'];
                    $fallback = $defaultFees[$code] ?? ['flat' => 0, 'percent' => 0];

                    $feeFlat = floatval(
                        $channel['totalFee']['fee']
                            ?? $channel['totalFee']['flat']
                            ?? $fallback['flat']
                    );

                    $feePercent = floatval(
                        $channel['totalFee']['feePercent']
                            ?? $channel['totalFee']['percent']
                            ?? $fallback['percent']
                    );

                    $group = $groupMap[$code] ?? 'Other';

                    PaymentMethod::updateOrCreate(
                        ['code' => $code, 'provider' => 'duitku'],
                        [
                            'name'           => $channel['paymentName'] ?? $code,
                            'type'           => $channel['paymentName'] ?? 'Unknown',
                            'group'          => $group,
                            'fee'            => $feeFlat,
                            'fee_percent'    => $feePercent,
                            'minimum_amount' => $channel['minimum'] ?? 0,
                            'maximum_amount' => $channel['maximum'] ?? 999999999,
                            'status'         => ($channel['status'] ?? 'ON') === 'ON' ? 1 : 0,
                            'images'         => $channel['paymentImage'] ?? null,
                        ]
                    );
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Duitku channels berhasil diperbarui dengan fee default dan group yang benar.'
                ]);
            }

            Log::error('Duitku fetch error: ' . $response->body());

            return response()->json([
                'success' => false,
                'message' => $responseData['responseMessage'] ?? 'Gagal mengambil data dari Duitku.'
            ], 400);
        } catch (\Exception $e) {
            Log::error('Exception Duitku fetch: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghubungi API Duitku.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
