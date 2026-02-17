<?php

namespace App\Modules\Prescription\Events;

use App\Domain\Shared\Events\DomainEvent;
use App\Modules\Prescription\Models\Prescription;

class PrescriptionRejected extends DomainEvent
{
    public function __construct(
        public readonly Prescription $prescription,
        public readonly int $reviewedByUserId,
        public readonly string $reason,
        \DateTimeImmutable $occurredAt = new \DateTimeImmutable()
    ) {
        parent::__construct($occurredAt);
    }
}
