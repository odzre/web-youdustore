<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Models\Deposit;
use App\Jobs\SendOrderEmail;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;

class UpdateExpiredPayments extends Command
{
    protected $signature = 'cek:expire';
    protected $description = 'Cek order & deposit yang expired, update status, dan kirim notifikasi';

    public function handle(NotificationService $notificationService)
    {
        $now = now();

        // ===============================
        // 🔹 1. CEK ORDER YANG EXPIRED
        // ===============================
        $expiredOrders = Order::where('payment_status', 'UNPAID')
            ->where('expired_time', '<', $now->timestamp)
            ->get();

        foreach ($expiredOrders as $order) {

            // Update status order
            $order->update([
                'payment_status' => 'EXPIRED',
                'buy_status'     => 'Batal',
            ]);

            // ===============================
            // ✅ KIRIM NOTIFIKASI WA EXPIRED
            // ===============================
            // (AMAN: akan dicek global & template active di service)
            if (!empty($order->whatsapp)) {
                $notificationService->paymentExpired($order);
            }

            // ===============================
            // 📧 KIRIM EMAIL (JIKA ADA)
            // ===============================
            if (!empty($order->email)) {
                dispatch(new SendOrderEmail($order));
            }
        }

        if ($expiredOrders->count() > 0) {
            //  Log::info("[CRON] {$expiredOrders->count()} order ditandai EXPIRED & notifikasi diproses.");
        }

        // ===============================
        // 🔹 2. CEK DEPOSIT YANG EXPIRED
        // ===============================
        $expiredDeposits = Deposit::where('payment_status', 'UNPAID')
            ->where('expired_at', '<', $now)
            ->get();

        foreach ($expiredDeposits as $deposit) {
            $deposit->update([
                'payment_status' => 'EXPIRED',
                'status_desc'    => 'Waktu pembayaran telah habis',
            ]);
        }

        if ($expiredDeposits->count() > 0) {
            // Log::info("[CRON] {$expiredDeposits->count()} deposit ditandai EXPIRED.");
        }

        // ===============================
        // 🔹 3. OUTPUT KE TERMINAL
        // ===============================
        $this->info("Order expired   : " . $expiredOrders->count());
        $this->info("Deposit expired : " . $expiredDeposits->count());

        return Command::SUCCESS;
    }
}
