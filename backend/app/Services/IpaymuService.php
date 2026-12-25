<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class IpaymuService
{
    protected string $va;
    protected string $apiKey;
    protected string $environment;

    public function __construct()
    {
        $settings = Setting::pluck('value', 'key');
        $this->va = $settings['ipaymu.va'] ?? '';
        $this->apiKey = $settings['ipaymu.api_key'] ?? '';
        $this->environment = $settings['ipaymu.environment'] ?? 'sandbox';
    }

    protected function baseUrl(): string
    {
        return $this->environment === 'production'
            ? 'https://my.ipaymu.com/api/v2'
            : 'https://sandbox.ipaymu.com/api/v2';
    }

    /**
     * Generate valid iPaymu Signature
     */
    protected function generateSignature(string $method, array $body): array
    {
        ksort($body);

        $jsonBody = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $bodyHash = strtolower(hash('sha256', $jsonBody));
        $stringToSign = strtoupper($method) . ':' . $this->va . ':' . $bodyHash . ':' . $this->apiKey;
        $signature = hash_hmac('sha256', $stringToSign, $this->apiKey);
        $timestamp = now()->format('YmdHis');

        return [$signature, $jsonBody, $timestamp, $stringToSign];
    }

    /**
     * Create Payment Direct (supports all payment types)
     */
    public function createTransaction(
        string $orderId,
        float $finalPrice,
        string $channelCode,
        ?string $email,
        string $whatsapp,
        string $productTitle,
        string $gameTitle,
        string $paymentName,
        ?string $paymentMethod = null
    ) {
        if (empty($this->va) || empty($this->apiKey)) {
            return ['success' => false, 'message' => 'Konfigurasi iPaymu belum lengkap.'];
        }

        $callbackUrl = env('APP_URL') . '/api/ipaymu/callback';
        $redirectUrl = config('app.front_url') . "/invoices/{$orderId}";

        // Auto detect payment method
        $methodMap = [
            'bca'       => 'va',
            'bni'       => 'va',
            'bri'       => 'va',
            'permata'   => 'va',
            'bsi'       => 'va',
            'mandiri'   => 'va',
            'cimb'      => 'va',
            'danamon'   => 'va',
            'alfamart'  => 'cstore',
            'indomaret' => 'cstore',
            'mpm'       => 'qris',
            'qris'      => 'qris',
            'akulaku'   => 'paylater',
            'rpx'       => 'cod',
            'cc'        => 'cc',
        ];
        $method = $paymentMethod ?? ($methodMap[$channelCode] ?? 'va');

        $body = [
            'name'            => $gameTitle,
            'phone'           => $whatsapp,
            'email'           => $email ?? 'default@email.io',
            'amount'          => $finalPrice,
            'notifyUrl'       => $callbackUrl,
            'referenceId'     => $orderId,
            'paymentMethod'   => $method,
            'paymentChannel'  => $channelCode,
            'expired'         => 24,
            'expiredType'     => 'hours',
            'feeDirection'    => 'MERCHANT',
            'comments'        => "Payment for {$productTitle}",
            'product'         => [$productTitle],
            'qty'             => [1],
            'price'           => [$finalPrice],
            'account'         => $this->va,
            'successUrl'      => $redirectUrl,
            'cancelUrl'       => $redirectUrl,
        ];

        [$signature, $jsonBody, $timestamp, $stringToSign] = $this->generateSignature('POST', $body);

        Log::info('[IPAYMU SIGN DEBUG]', [
            'va' => $this->va,
            'stringToSign' => $stringToSign,
            'signature' => $signature,
            'jsonBody' => $jsonBody,
        ]);

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'va'           => $this->va,
                'signature'    => $signature,
                'timestamp'    => $timestamp,
            ])->withBody($jsonBody, 'application/json')
                ->post($this->baseUrl() . '/payment/direct');

            $json = $response->json();
            Log::info('[IPAYMU CREATE DIRECT]', ['orderId' => $orderId, 'res' => $json]);

            if (($json['Status'] ?? 0) != 200) {
                return [
                    'success' => false,
                    'message' => $json['Message'] ?? 'Gagal membuat transaksi di iPaymu',
                    'data' => $json,
                ];
            }

            $data = $json['Data'] ?? [];

            $qrisImage = null;
            if ($method === 'qris' && !empty($data['SessionId'])) {
                $qrisImage = $this->getQrisImage($data['SessionId']);
            }

            return [
                'success' => true,
                'data' => [
                    'amount'         => $data['Total'] ?? $finalPrice,
                    'fee'            => $data['Fee'] ?? 0,
                    'payment_code'   => $qrisImage
                        ? 'data:image/png;base64,' . $qrisImage
                        : ($data['PaymentNo'] ?? null),
                    'payment_name'   => $paymentName,
                    'payment_method' => $method,
                    'expired_time'   => strtotime($data['Expired'] ?? '+24 hours'),
                    'payment_status' => 'UNPAID',
                    'transaction_id' => $data['TransactionId'] ?? null,
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('[IPAYMU ERROR DIRECT]', ['orderId' => $orderId, 'error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Gagal membuat transaksi di iPaymu: ' . $e->getMessage()];
        }
    }

    public function getQrisImage(?string $sessionId): ?string
    {
        if (!$sessionId) return null;
        try {
            $body = ['session_id' => $sessionId];
            [$signature, $jsonBody, $timestamp] = $this->generateSignature('POST', $body);

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'va'           => $this->va,
                'signature'    => $signature,
                'timestamp'    => $timestamp,
            ])->withBody($jsonBody, 'application/json')
                ->post($this->baseUrl() . '/qris/image');

            $json = $response->json();
            Log::info('[IPAYMU QRIS GET]', ['session_id' => $sessionId, 'res' => $json]);
            return $json['Data']['Image'] ?? null;
        } catch (\Throwable $e) {
            Log::warning('[IPAYMU QRIS GET ERROR]', ['session_id' => $sessionId, 'error' => $e->getMessage()]);
            return null;
        }
    }
}
