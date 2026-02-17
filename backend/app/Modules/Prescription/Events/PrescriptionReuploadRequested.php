<?php

namespace App\Modules\Prescription\Events;

use App\Domain\Shared\Events\DomainEvent;
use App\Modules\Prescription\Models\Prescription;

class PrescriptionReuploadRequested extends DomainEvent
{
    public function __construct(
        public readonly Prescription $prescription,
        public readonly int $reviewedByUserId,
        public readonly ?string $notes,
        \DateTimeImmutable $occurredAt = new \DateTimeImmutable()
    ) {
        parent::__construct($occurredAt);
    }
}
