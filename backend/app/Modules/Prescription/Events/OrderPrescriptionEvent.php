<?php

namespace App\Modules\Prescription\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Realtime event for prescription flow (upload, approved, rejected, reupload requested).
 * Broadcast to order channel so user and staff get updates.
 */
class OrderPrescriptionEvent implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public readonly int $orderId,
        public readonly string $event,
        public readonly array $payload
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('order.' . $this->orderId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'prescription.' . $this->event;
    }
}
