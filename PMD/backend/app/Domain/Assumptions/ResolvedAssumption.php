<?php

namespace App\Domain\Assumptions;

use DateTimeImmutable;

final readonly class ResolvedAssumption
{
    public function __construct(
        public string $id,
        public AssumptionKey $key,
        public int $value,
        public DateTimeImmutable $effectiveFrom,
    ) {}
}
