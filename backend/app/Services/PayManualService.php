<?php

namespace App\Services;

use App\Models\Order;

class PayManualService
{
    public function createTransaction(Order $order, $paymentMethod)
    {
        // Kirim notifikasi menunggu pembayaran


        // Balikan respons ke controller
        return [
            'success' => true,
            'message' => 'Pesanan manual berhasil dibuat. Silakan transfer sesuai instruksi.',
            'data' => [
                'payment_name'   => $paymentMethod->name,
                'payment_code'   => $paymentMethod->code,
                'account_name'   => $paymentMethod->account_name,
                'account_number' => $paymentMethod->account_number,
                'manual_qris'    => $paymentMethod->manual_qris
                    ? asset('storage/' . ltrim($paymentMethod->manual_qris, '/'))
                    : null,
            ]
        ];
    }
}
