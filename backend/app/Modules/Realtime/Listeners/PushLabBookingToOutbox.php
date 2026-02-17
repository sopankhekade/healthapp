<?php

namespace App\Modules\Realtime\Listeners;

use App\Modules\Labs\Events\LabBookingCreated;
use App\Modules\Realtime\Models\EventOutbox;
use App\Modules\Realtime\Services\EventOutboxService;

class PushLabBookingToOutbox
{
    public function __construct(private EventOutboxService $outbox) {}

    public function handle(LabBookingCreated $event): void
    {
        $booking = $event->booking;
        $payload = [
            'lab_booking_id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'status' => $booking->status,
            'scheduled_date' => $booking->scheduled_date?->toDateString(),
        ];
        $this->outbox->pushToUser($booking->user_id, EventOutbox::EVENT_LAB_BOOKING_UPDATED, $payload);
    }
}
