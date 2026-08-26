<?php

namespace App\Domain\Capacity;

use App\Domain\Finance\ValueLabel;

final readonly class AcquisitionCapacity
{
    /**
     * @param  list<string>  $assumptionIds
     */
    public function __construct(
        public int $availableCapitalCents,
        public int $requiredCapitalCents,
        public int $monthlyAccumulationCents,
        public int $protectedReserveCents,
        public int $monthsToCapacity,
        public ValueLabel $label,
        public array $assumptionIds,
        public string $wording,
    ) {}
}
