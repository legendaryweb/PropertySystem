<?php

namespace App\Domain\Acquisition;

/**
 * Total acquisition cost and actual capital invested are derived, never entered (L §3.1).
 */
final readonly class CostBasis
{
    public function __construct(
        public int $purchasePriceCents,
        public int $depositCents,
        public int $bondFundedCents,
        public int $acquisitionCostsCents,
        public int $totalAcquisitionCostCents,
        public int $actualCapitalInvestedCents,
    ) {}
}
