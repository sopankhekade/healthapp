<?php

namespace App\Modules\Realtime\Listeners;

use App\Modules\Labs\Events\LabResultReady;
use App\Modules\Realtime\Models\EventOutbox;
use App\Modules\Realtime\Services\EventOutboxService;

class PushLabResultReadyToOutbox
{
    public function __construct(private EventOutboxService $outbox) {}

    public function handle(LabResultReady $event): void
    {
        $booking = $event->booking;
        $payload = [
            'lab_booking_id' => $booking->id,
            'booking_number' => $booking->booking_number,
        ];
        $this->outbox->pushToUser($booking->user_id, EventOutbox::EVENT_REPORT_READY, $payload);
    }
}
