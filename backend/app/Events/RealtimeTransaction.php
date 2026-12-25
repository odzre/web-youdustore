<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\Order;

class RealtimeTransaction implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function broadcastOn()
    {
        return new Channel('realtimetransaction');
    }

    public function broadcastAs()
    {
        return 'realtimetransaction.updated';
    }

    public function broadcastWith()
    {

        $orderId = substr($this->order->order_id, 0, 3)
            . str_repeat('x', max(strlen($this->order->order_id) - 6, 0))
            . substr($this->order->order_id, -3);


        $wa = str_repeat('*', max(strlen($this->order->whatsapp) - 3, 0))
            . substr($this->order->whatsapp, -3);


        $totalPrice = $this->maskPrice($this->order->total_price);

        return [
            'order_id'    => $orderId,
            'total_price' => $totalPrice,
            'whatsapp'    => $wa,
            'buy_status'  => $this->order->buy_status,
            'updated_at'  => $this->order->updated_at->format('d-m-Y, H.i.s'),
        ];
    }


    private function maskPrice($price)
    {
        $str = (string) $price;
        $len = strlen($str);

        if ($len < 5) {
            $prefix = substr($str, 0, 1);
            $mask   = str_repeat('x', $len - 1);
            return $prefix . $mask;
        }

        $prefix = substr($str, 0, 2);
        $mask   = str_repeat('x', $len - 2);
        return $prefix . $mask;
    }
}
