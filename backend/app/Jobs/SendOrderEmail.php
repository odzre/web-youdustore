<?php

namespace App\Jobs;

use App\Mail\OrderCreatedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Models\Order;

class SendOrderEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $order;

    /**
     * Create a new job instance.
     */
    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if (empty($this->order->email)) {
            Log::warning("📭 Order {$this->order->order_id} tidak memiliki email, kirim email dibatalkan.");
            return;
        }

        try {
            Mail::to($this->order->email)->send(new OrderCreatedMail($this->order));
            Log::info("📧 Email OrderCreatedMail dikirim ke {$this->order->email} (Status: {$this->order->payment_status})");
        } catch (\Exception $e) {
            Log::error("❌ Gagal kirim email untuk order {$this->order->order_id}: " . $e->getMessage());
        }
    }
}
