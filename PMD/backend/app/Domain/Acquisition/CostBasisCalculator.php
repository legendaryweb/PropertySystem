<?php

namespace App\Domain\Acquisition;

final class CostBasisCalculator
{
    public const VERSION = '1';

    /**
     * @param  list<int>  $costCents  transfer, legal, registration, other
     */
    public function compute(
        int $purchasePriceCents,
        int $depositCents,
        int $bondFundedCents,
        array $costCents,
    ): CostBasis {
        $costs = array_sum($costCents);
        $total = $purchasePriceCents + $costs;
        $invested = $total - $bondFundedCents;

        return new CostBasis(
            purchasePriceCents: $purchasePriceCents,
            depositCents: $depositCents,
            bondFundedCents: $bondFundedCents,
            acquisitionCostsCents: $costs,
            totalAcquisitionCostCents: $total,
            actualCapitalInvestedCents: $invested,
        );
    }
}
