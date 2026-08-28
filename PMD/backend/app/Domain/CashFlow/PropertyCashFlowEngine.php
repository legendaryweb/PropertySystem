<?php

namespace App\Domain\CashFlow;

use App\Domain\Finance\ValueLabel;

final class PropertyCashFlowEngine
{
    public const VERSION = '1';

    public function compute(
        int $contractualRentalCents,
        int $otherIncomeCents,
        int $vacancyCents,
        int $unrecoverableArrearsCents,
        int $operatingExpensesCents,
        int $bondInterestCents,
        int $bondCapitalCents,
        int $additionalCapitalCents,
        int $totalBondPaymentCents,
        ValueLabel $label,
        int $receivedRentalCents = 0,
    ): PropertyCashFlow {
        $gross = $contractualRentalCents + $otherIncomeCents;
        $vacancyAdjusted = $gross - $vacancyCents - $unrecoverableArrearsCents;
        $noi = $vacancyAdjusted - $operatingExpensesCents;
        $profit = $noi - $bondInterestCents;
        $debtReduction = $bondCapitalCents + $additionalCapitalCents;
        $cashFlow = $noi - $totalBondPaymentCents;

        return new PropertyCashFlow(
            grossRentalCents: $gross,
            vacancyAdjustedRentalCents: $vacancyAdjusted,
            operatingExpensesCents: $operatingExpensesCents,
            netOperatingIncomeCents: $noi,
            financingCostCents: $bondInterestCents,
            profitAfterInterestCents: $profit,
            bondCapitalCents: $bondCapitalCents,
            totalBondPaymentCents: $totalBondPaymentCents,
            netCashFlowCents: $cashFlow,
            debtReductionCents: $debtReduction,
            otherIncomeCents: $otherIncomeCents,
            receivedRentalCents: $receivedRentalCents,
            label: $label,
        );
    }
}
