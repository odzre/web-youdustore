<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\PaymentMethod;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TokopayService
{
    protected $merchantId;
    protected $secretKey;

    public function __construct()
    {
        $this->merchantId = Setting::where('key', 'tokopay.merchant_id')->value('value');
        $this->secretKey  = Setting::where('key', 'tokopay.secret_key')->value('value');
    }

    public function createTransaction(
        string $orderId,
        float $final_price,
        string $channelCode,
        ?string $email,
        string $whatsapp,
        string $productTitle,
        string $gameTitle,
        string $paymentName
    ) {
        $merchantId = $this->merchantId;
        $secretKey  = $this->secretKey;

        $signature   = md5($merchantId . ':' . $secretKey . ':' . $orderId);
        $redirectUrl = config('app.front_url') . "/invoices/{$orderId}";

        // waktu expired per channel
        $expiredMap = [
            'BRIVA' => 1440,
            'BCAVA' => 2880,
            'BNIVA' => 60,
            'MANDIRIVA' => 60,
            'PERMATAVA' => 1440,
            'CIMBVA' => 60,
            'DANAMONVA' => 60,
            'BSIVA' => 1440,
            'BNCVA' => 1440,
            'PERMATAVAA' => 1440,
            'SHOPEEPAY' => 10,
            'GOPAY' => 10,
            'DANA' => 10,
            'LINKAJA' => 10,
            'VIRGO' => 60,
            'ASTRAPAY' => 60,
            'OVOPUSH' => 10,
            'DANA_REALTIME' => 60,
            'SHOPEEPAY_REALTIME' => 60,
            'QRIS' => 10,
            'QRISREALTIME' => 60,
            'QRIS_CUSTOM' => 60,
            'ALFAMART' => 4320,
            'INDOMARET' => 4320,
            'TELKOMSEL' => 1440,
            'AXIS' => 1440,
            'XL' => 1440,
            'TRI' => 1440,
            'SMARTFREN' => 1440,
        ];

        $expiredMinutes   = $expiredMap[$channelCode] ?? 60;
        $expiredTimestamp = time() + ($expiredMinutes * 60);



        $payload = [
            'merchant_id'    => $merchantId,
            'kode_channel'   => $channelCode,
            'reff_id'        => $orderId,
            'amount'         => (int) $final_price,
            'customer_name'  => env('APP_NAME'),
            'customer_email' => $email ?? 'default@email.io',
            'customer_phone' => $whatsapp,
            'redirect_url'   => $redirectUrl,
            'expired_ts'     => $expiredTimestamp,
            'signature'      => $signature,
            'items'          => [[
                'product_code' => $gameTitle,
                'name'         => $productTitle,
                'price'        => (int) $final_price,
                'product_url'  => $redirectUrl,
                'image_url'    => $redirectUrl,
            ]],
        ];

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post('https://api.tokopay.id/v1/order', $payload);

            $json = $response->json();

            if (!($json['status'] ?? null) || $json['status'] !== 'Success') {
                Log::warning("Tokopay Gagal [{$orderId}]:", ['response' => $json]);

                return [
                    'success' => false,
                    'message' =>
                    $json['error_msg'] ?? // 🔥 INI YANG BENAR
                        $json['message'] ??
                        'Gagal membuat transaksi di Tokopay',
                ];
            }

            $data = $json['data'] ?? [];

            return [
                'success' => true,
                'data' => [
                    'amount'        => $final_price,
                    'fee'           => 0,
                    'pay_url'       => $data['pay_url'] ?? null,
                    'payment_code'  => $data['qr_link'] ?? $data['nomor_va'] ?? $data['checkout_url'] ?? null,
                    'qr_link'       => $data['qr_link'] ?? null,
                    'qr_string'     => $data['qr_string'] ?? null,
                    'payment_name'  => $paymentName,
                    'payment_guide' => $data['panduan_pembayaran'] ?? null,
                    'expired_time'  => $expiredTimestamp,
                    'expired_ts'    => $expiredTimestamp,
                ],
            ];
        } catch (\Exception $e) {
            Log::error("Tokopay Order Error [{$orderId}]: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal membuat transaksi di Tokopay: ' . $e->getMessage(),
            ];
        }
    }
}
