<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\Order;

class BuyStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function broadcastOn()
    {
        return new Channel('buystatus');
    }

    public function broadcastAs()
    {
        return 'buystatus.updated';
    }

    public function broadcastWith()
    {
        return [
            'order_id' => $this->order->order_id,
            'buy_status' => $this->order->buy_status,
            'payment_status' => $this->order->payment_status,
        ];
    }
}
