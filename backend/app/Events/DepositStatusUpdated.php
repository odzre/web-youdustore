<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\Deposit;

class DepositStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public $deposit;

    public function __construct(Deposit $deposit)
    {
        $this->deposit = $deposit;
    }

    public function broadcastOn()
    {
        return new Channel('deposits'); // 🔥 WAJIB sama dengan frontend
    }

    public function broadcastAs()
    {
        return 'deposit.updated'; // 🔥 WAJIB sama dengan frontend
    }

    public function broadcastWith()
    {
        return [
            'invoice' => $this->deposit->invoice_number,
            'payment_status' => strtoupper($this->deposit->payment_status),
        ];
    }
}
