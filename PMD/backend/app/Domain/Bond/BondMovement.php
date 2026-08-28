<?php

namespace App\Domain\Bond;

use DateTimeImmutable;

final readonly class BondMovement
{
    public function __construct(
        public DateTimeImmutable $occurredOn,
        public BondMovementType $type,
        public int $amountCents,
    ) {
        if ($amountCents <= 0) {
            throw new \InvalidArgumentException('Movement amount must be positive cents.');
        }
    }
}
