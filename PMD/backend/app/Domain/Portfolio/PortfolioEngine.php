<?php

namespace App\Domain\Portfolio;

use App\Domain\Finance\ValueLabel;

final class PortfolioEngine
{
    public const VERSION = '1';

    /**
     * @param  list<PropertyPosition>  $properties
     */
    public function consolidate(string $ownershipEntityId, array $properties, ValueLabel $label): PortfolioPosition
    {
        $acquisition = 0;
        $valuation = 0;
        $debt = 0;
        $rental = 0;
        $expenses = 0;
        $noi = 0;
        $profit = 0;
        $cash = 0;
        $ids = [];

        foreach ($properties as $property) {
            $share = $property->ownershipShareBps;
            $ids[] = $property->propertyId;
            $acquisition += $this->share($property->acquisitionCostCents, $share);
            $valuation += $this->share($property->valuationCents, $share);
            $debt += $this->share($property->bondOutstandingCents, $share);
            $rental += $this->share($property->cashFlow->vacancyAdjustedRentalCents, $share);
            $expenses += $this->share($property->cashFlow->operatingExpensesCents, $share);
            $noi += $this->share($property->cashFlow->netOperatingIncomeCents, $share);
            $profit += $this->share($property->cashFlow->profitAfterInterestCents, $share);
            $cash += $this->share($property->cashFlow->netCashFlowCents, $share);
        }

        $equity = $valuation - $debt;
        $ltv = $valuation === 0 ? 0 : intdiv($debt * 10_000, $valuation);
        $grossYield = $acquisition === 0 ? 0 : intdiv($rental * 12 * 10_000, $acquisition);
        $netYield = $acquisition === 0 ? 0 : intdiv($noi * 12 * 10_000, $acquisition);
        $dscr = $noi === 0 ? 0 : intdiv($this->totalBond($properties) * 10_000, $noi);

        return new PortfolioPosition(
            ownershipEntityId: $ownershipEntityId,
            totalAcquisitionCostCents: $acquisition,
            totalValuationCents: $valuation,
            totalDebtCents: $debt,
            totalEquityCents: $equity,
            totalRentalCents: $rental,
            totalExpensesCents: $expenses,
            totalNoiCents: $noi,
            totalProfitCents: $profit,
            totalCashFlowCents: $cash,
            ltvBps: $ltv,
            grossYieldBps: $grossYield,
            netYieldBps: $netYield,
            debtServiceBps: $dscr,
            includedPropertyIds: $ids,
            label: $label,
        );
    }

    /**
     * @param  list<PropertyPosition>  $properties
     */
    private function totalBond(array $properties): int
    {
        $total = 0;
        foreach ($properties as $property) {
            $total += $this->share($property->cashFlow->totalBondPaymentCents, $property->ownershipShareBps);
        }

        return $total;
    }

    private function share(int $cents, int $shareBps): int
    {
        return intdiv($cents * $shareBps, 10_000);
    }
}
