<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TripayService
{
    protected $merchantCode;
    protected $apiKey;
    protected $privateKey;

    public function __construct()
    {
        $this->merchantCode = Setting::where('key', 'tripay.merchant')->value('value');
        $this->apiKey       = Setting::where('key', 'tripay.apikey')->value('value');
        $this->privateKey   = Setting::where('key', 'tripay.privatekey')->value('value');
    }

    public function createTransaction($paymentMethod, $orderId, $product, $final_price, $email, $whatsapp)
    {
        $payload = [
            'method'        => $paymentMethod->code,
            'merchant_ref'  => $orderId,
            'amount'        => $final_price,
            'customer_name' => env('APP_NAME'),
            'customer_email' => $email ?? 'default@email.io',
            'customer_phone' => $whatsapp,
            'order_items'   => [[
                'sku'      => 'PROD-' . $product->id,
                'name'     => $product->title,
                'price'    => $final_price,
                'quantity' => 1,
            ]],
            'expired_time'  => time() + (24 * 60 * 60),
            'signature'     => hash_hmac('sha256', $this->merchantCode . $orderId . $final_price, $this->privateKey),
        ];

        try {
            $response = Http::withToken($this->apiKey)->post('https://tripay.co.id/api/transaction/create', $payload);
            $json = $response->json();

            Log::info("Tripay Response [{$orderId}]:", $json);

            if (!($json['success'] ?? false)) {
                return ['success' => false, 'message' => $json['message'] ?? 'Gagal membuat transaksi Tripay'];
            }

            $data   = $json['data'] ?? [];
            $amount = $data['amount'] ?? $final_price;
            $fee    = $amount - $final_price;

            return [
                'success' => true,
                'data'    => array_merge($data, ['fee' => $fee]),
            ];
        } catch (\Exception $e) {
            Log::error("Tripay Error [{$orderId}]: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
