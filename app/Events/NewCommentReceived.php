<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewCommentReceived implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly string $name,
        public readonly string $message,
        public readonly bool $isOrder = false,
        public readonly ?string $productCode = null,
        public readonly ?int $quantity = null
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('live-orders');
    }

    public function broadcastAs(): string
    {
        return 'comment.received';
    }

    public function broadcastWith(): array
    {
        return [
            'name'         => $this->name,
            'message'      => $this->message,
            'is_order'     => $this->isOrder,
            'product_code' => $this->productCode,
            'quantity'     => $this->quantity,
        ];
    }
}
