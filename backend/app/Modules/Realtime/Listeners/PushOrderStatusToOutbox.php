<?php

namespace App\Modules\Realtime\Listeners;

use App\Modules\Orders\Events\OrderStatusChanged;
use App\Modules\Realtime\Models\EventOutbox;
use App\Modules\Realtime\Services\EventOutboxService;

class PushOrderStatusToOutbox
{
    public function __construct(private EventOutboxService $outbox) {}

    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order;
        $payload = [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'from_status' => $event->fromStatus,
            'to_status' => $event->toStatus,
            'notes' => $event->notes,
        ];
        $this->outbox->pushToOrder($order->id, EventOutbox::EVENT_ORDER_STATUS_UPDATED, $payload);
        $this->outbox->pushToUser($order->user_id, EventOutbox::EVENT_ORDER_STATUS_UPDATED, $payload);
    }
}
