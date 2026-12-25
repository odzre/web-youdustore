<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Services\ButterflyshopService;
use Illuminate\Support\Facades\Log;

class CheckButterflyshopOrderStatus extends Command
{
    protected $signature = 'order:check-butterflyshop';
    protected $description = 'Cek status order Butterflyshop yang masih Proses secara manual (fallback)';

    public function handle()
    {
        $orders = Order::where('buy_status', 'Proses')
            ->where('provider', 'Butterflyshop')
            ->where('created_at', '>=', now()->subHours(24))
            ->get();

        if ($orders->isEmpty()) {
            $this->info('✅ Tidak ada order Butterflyshop yang sedang Proses.');
            return;
        }

        $service = app(ButterflyshopService::class);
        $count = 0;

        foreach ($orders as $order) {
            $this->info("🔄 Mengecek order: {$order->order_id}...");
            
            $res = $service->checkStatus($order);
            
            if ($res['success']) {
                $this->info("   ➜ Status: {$res['vendor_status']}");
                $count++;
            } else {
                $this->error("   ❌ Gagal: " . ($res['message'] ?? 'Unknown error'));
            }
            
            sleep(1);
        }

        $this->info("✅ Berhasil mengecek {$count} order Butterflyshop.");
    }
}
