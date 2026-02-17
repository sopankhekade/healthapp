<?php

namespace App\Modules\Auth\Events;

use App\Domain\Shared\Events\DomainEvent;
use App\Modules\Auth\Models\User;

class UserRegistered extends DomainEvent
{
    public function __construct(
        public readonly User $user,
        \DateTimeImmutable $occurredAt = new \DateTimeImmutable()
    ) {
        parent::__construct($occurredAt);
    }
}
