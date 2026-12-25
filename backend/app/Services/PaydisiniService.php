<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaydisiniService
{
    protected $apiKey;

    public function __construct()
    {
        $this->apiKey = Setting::where('key', 'paydisini.api_key')->value('value');
    }

    public function createTransaction($orderId, $final_price, $paymentMethodCode, $email, $whatsapp, $productTitle)
    {
        $validTime = 1800;

        $payload = [
            'key'            => $this->apiKey,
            'request'        => 'new',
            'unique_code'    => $orderId,
            'service'        => $paymentMethodCode,
            'amount'         => $final_price,
            'note'           => 'Topup ' . $productTitle,
            'valid_time'     => $validTime,
            'type_fee'       => 1,
            'payment_guide'  => true,
            'customer_email' => $email,
            'ewallet_phone'  => $whatsapp,
            'signature'      => md5($this->apiKey . $orderId . $paymentMethodCode . $final_price . $validTime . 'NewTransaction'),
        ];

        try {
            $response = Http::asForm()->post('https://api.paydisini.co.id/v1/', $payload);
            $json = $response->json();

            Log::info("Paydisini Response [{$orderId}]:", $json);

            if (($json['success'] ?? false) !== true) {
                return ['success' => false, 'message' => $json['message'] ?? 'Gagal transaksi Paydisini'];
            }

            $data   = $json['data'] ?? [];
            $amount = $data['amount'] ?? $final_price;
            $fee    = $amount - $final_price;

            return [
                'success' => true,
                'data'    => array_merge($data, ['fee' => $fee]),
            ];
        } catch (\Exception $e) {
            Log::error("Paydisini Error [{$orderId}]: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
