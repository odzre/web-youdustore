<?php

namespace App\Services;

use App\Models\Order;
use App\Models\SaldoLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RefundService
{
    /**
     * Refund saldo yang BENAR & AMAN
     */
    public function refund(Order $order, string $reason = 'Refund saldo order gagal'): bool
    {
        // 1️⃣ Hanya saldo
        if (strtolower($order->payment_method) !== 'saldo') {
            Log::warning("REFUND SKIP: {$order->order_id} bukan saldo");
            return false;
        }

        // 2️⃣ Hanya jika sudah PAID
        if ($order->payment_status !== 'PAID') {
            Log::warning("REFUND SKIP: {$order->order_id} status {$order->payment_status}");
            return false;
        }

        $user = $order->user;
        if (!$user) {
            Log::error("REFUND FAIL: User tidak ditemukan ({$order->order_id})");
            return false;
        }

        DB::transaction(function () use ($order, $user, $reason) {

            // 3️⃣ Anti double refund
            $alreadyRefunded = SaldoLog::where('order_id', $order->order_id)
                ->where('type', 'credit')
                ->exists();

            if ($alreadyRefunded) {
                throw new \Exception("Order {$order->order_id} sudah direfund");
            }

            $before = $user->saldo;
            $amount = $order->total_price;

            // 4️⃣ Refund saldo
            $user->increment('saldo', $amount);

            SaldoLog::create([
                'user_id'       => $user->id,
                'order_id'      => $order->order_id,
                'type'          => 'credit',
                'amount'        => $amount,
                'amount_before' => $before,
                'amount_after'  => $before + $amount,
                'description'   => $reason,
            ]);

            // 5️⃣ UPDATE STATUS YANG BENAR
            $order->update([
                'payment_status' => 'REFUNDED',
                'buy_status'     => 'Batal',
            ]);

            Log::info("✔ REFUND SALDO OK: {$order->order_id} ({$amount})");
        });

        return true;
    }
}
