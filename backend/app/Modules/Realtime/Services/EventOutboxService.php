<?php

namespace App\Modules\Realtime\Services;

use App\Modules\Realtime\Models\EventOutbox;

/**
 * Write events to the outbox for guaranteed delivery (realtime + FCM).
 * Channels: user.{id}, order.{id}, staff.{team}, vendor.{id}
 */
class EventOutboxService
{
    public function push(
        string $channelType,
        string $channelKey,
        string $eventType,
        array $payload
    ): EventOutbox {
        return EventOutbox::query()->create([
            'channel_type' => $channelType,
            'channel_key' => (string) $channelKey,
            'event_type' => $eventType,
            'payload' => $payload,
        ]);
    }

    public function pushToOrder(int $orderId, string $eventType, array $payload): EventOutbox
    {
        return $this->push(EventOutbox::CHANNEL_ORDER, (string) $orderId, $eventType, $payload);
    }

    public function pushToUser(int $userId, string $eventType, array $payload): EventOutbox
    {
        return $this->push(EventOutbox::CHANNEL_USER, (string) $userId, $eventType, $payload);
    }

    public function pushToStaff(string $team, string $eventType, array $payload): EventOutbox
    {
        return $this->push(EventOutbox::CHANNEL_STAFF, $team, $eventType, $payload);
    }

    public function pushToVendor(int $vendorId, string $eventType, array $payload): EventOutbox
    {
        return $this->push(EventOutbox::CHANNEL_VENDOR, (string) $vendorId, $eventType, $payload);
    }
}
