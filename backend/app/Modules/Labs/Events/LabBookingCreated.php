<?php

namespace App\Modules\Labs\Events;

use App\Domain\Shared\Events\DomainEvent;
use App\Modules\Labs\Models\LabBooking;

class LabBookingCreated extends DomainEvent
{
    public function __construct(
        public readonly LabBooking $booking,
        \DateTimeImmutable $occurredAt = new \DateTimeImmutable()
    ) {
        parent::__construct($occurredAt);
    }
}
