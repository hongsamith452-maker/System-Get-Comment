<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewOrderCaptured implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly Order $order) {}

    public function broadcastOn(): Channel
    {
        return new Channel('live-orders');
    }

    public function broadcastAs(): string
    {
        return 'order.captured';
    }

    public function broadcastWith(): array
    {
        return [
            'order' => [
                'id'            => $this->order->id,
                'order_number'  => $this->order->order_number,
                'customer_name' => $this->order->customer_name,
                'phone'         => $this->order->phone,
                'product_code'  => $this->order->product_code,
                'product_name'  => $this->order->product_name,
                'unit_price'    => (float) $this->order->unit_price,
                'quantity'      => $this->order->quantity,
                'total_price'   => (float) $this->order->total_price,
                'status'        => $this->order->status,
                'raw_comment'   => $this->order->raw_comment,
                'created_at'    => $this->order->created_at->toIso8601String(),
            ],
        ];
    }
}
