<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use App\Models\Setting;

class DuitkuService
{
    protected $merchantCode;
    protected $apiKey;
    protected $environment;

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key');

        $this->merchantCode = $settings['duitku.merchant'] ?? null;
        $this->apiKey = $settings['duitku.apikey'] ?? null;
        $this->environment = $settings['duitku.environment'] ?? 'sandbox';
    }

    public function createTransaction($paymentMethod, $orderId, $product, $finalPrice, $email, $whatsapp)
    {
        try {
            $callbackUrl = env('APP_URL') . '/api/duitku/callback';
            $returnUrl = env('FRONT_URL') . "/invoices/{$orderId}";

            $baseUrl = $this->environment === 'production'
                ? 'https://passport.duitku.com/webapi/api/merchant/v2/inquiry'
                : 'https://sandbox.duitku.com/webapi/api/merchant/v2/inquiry';

            // ✅ WAJIB: amount harus integer
            $amount = (int) $finalPrice;

            // ✅ FIX SIGNATURE SESUAI DOKUMENTASI
            $signature = md5(
                $this->merchantCode . $orderId . $amount . $this->apiKey
            );

            $expiryPeriod = $this->getExpiryPeriod($paymentMethod->code);

            $payload = [
                'merchantCode'     => $this->merchantCode,
                'paymentAmount'    => $amount,
                'paymentMethod'    => $paymentMethod->code,
                'merchantOrderId'  => $orderId,
                'productDetails'   => $product->title ?? 'Deposit Saldo',
                'email'            => $email ?: 'default@email.io',
                'phoneNumber'      => $whatsapp,
                'itemDetails'      => [
                    [
                        'name'     => $product->title ?? 'Deposit Saldo',
                        'price'    => $amount,
                        'quantity' => 1,
                    ]
                ],
                'customerVaName'   => env('APP_NAME'),
                'callbackUrl'      => $callbackUrl,
                'returnUrl'        => $returnUrl,
                'expiryPeriod'     => $expiryPeriod,
                'signature'        => $signature,
            ];

            // ✅ DEBUG (hapus kalau sudah aman)
            Log::info('DUITKU REQUEST', [
                'url' => $baseUrl,
                'payload' => $payload,
            ]);

            $client = new Client();
            $response = $client->post($baseUrl, [
                'headers' => ['Content-Type' => 'application/json'],
                'json'    => $payload,
            ]);

            $responseData = json_decode($response->getBody(), true);

            return [
                'success' => $responseData['statusCode'] == '00',
                'data'    => $responseData,
                'message' => $responseData['statusMessage'] ?? 'Gagal membuat transaksi',
            ];
        } catch (RequestException $e) {
            Log::error('❌ [DUITKU] Error: ' . $e->getMessage());

            $json = null;

            if ($e->hasResponse()) {
                $responseBody = (string) $e->getResponse()->getBody();
                $json = json_decode($responseBody, true);
            }

            return [
                'success' => false,
                'message' =>
                $json['Message'] ??
                    $json['message'] ??
                    'Gagal membuat transaksi di Duitku',
                'data' => [],
            ];
        }
    }

    private function getExpiryPeriod($code)
    {
        $map = [
            'VC' => 30,
            'BC' => 1440,
            'M2' => 1440,
            'VA' => 1440,
            'I1' => 1440,
            'B1' => 1440,
            'BT' => 1440,
            'A1' => 1440,
            'AG' => 1440,
            'NC' => 1440,
            'BR' => 1440,
            'S1' => 1440,
            'DM' => 1440,
            'BV' => 1440,
            'FT' => 1440,
            'IR' => 1440,
            'OV' => 10,
            'SA' => 10,
            'LF' => 24,
            'LA' => 24,
            'DA' => 1440,
            'SL' => 30,
            'OL' => 15,
            'SP' => 10,
            'DQ' => 10,
            'GQ' => 10,
            'SQ' => 10,
            'NQ' => 24,
            'DN' => 1440,
            'AT' => 720,
            'JP' => 10,
        ];

        return $map[$code] ?? 60;
    }
}
