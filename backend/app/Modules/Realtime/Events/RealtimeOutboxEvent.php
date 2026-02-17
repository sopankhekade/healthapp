<?php

namespace App\Modules\Realtime\Events;

use App\Modules\Realtime\Models\EventOutbox;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Single broadcast event built from outbox row. Sent to user.{id}, order.{id}, staff.{team}, or vendor.{id}.
 */
class RealtimeOutboxEvent implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public readonly string $channelType,
        public readonly string $channelKey,
        public readonly string $eventType,
        public readonly array $payload
    ) {}

    public function broadcastOn(): array
    {
        $name = $this->channelType . '.' . $this->channelKey;
        return [new PrivateChannel($name)];
    }

    public function broadcastAs(): string
    {
        return $this->eventType;
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
