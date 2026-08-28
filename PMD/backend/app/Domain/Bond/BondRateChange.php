<?php

namespace App\Domain\Bond;

use DateTimeImmutable;

final readonly class BondRateChange
{
    public function __construct(
        public DateTimeImmutable $effectiveOn,
        public int $rateBps,
    ) {
        if ($rateBps < 0) {
            throw new \InvalidArgumentException('Rate in basis points must be >= 0.');
        }
    }
}
