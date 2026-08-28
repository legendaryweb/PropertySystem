<?php

namespace App\Domain\Portfolio;

use App\Domain\CashFlow\PropertyCashFlow;

final readonly class PropertyPosition
{
    public function __construct(
        public string $propertyId,
        public int $acquisitionCostCents,
        public int $valuationCents,
        public int $bondOutstandingCents,
        public PropertyCashFlow $cashFlow,
        public int $ownershipShareBps,
    ) {}
}
