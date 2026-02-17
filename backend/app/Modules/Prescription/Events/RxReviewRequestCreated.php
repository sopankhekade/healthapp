<?php

namespace App\Modules\Prescription\Events;

use App\Domain\Shared\Events\DomainEvent;
use App\Modules\Prescription\Models\RxReviewRequest;

class RxReviewRequestCreated extends DomainEvent
{
    public function __construct(
        public readonly RxReviewRequest $rxReviewRequest,
        \DateTimeImmutable $occurredAt = new \DateTimeImmutable()
    ) {
        parent::__construct($occurredAt);
    }
}
