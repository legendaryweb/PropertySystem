<?php

namespace App\Domain\CashFlow;

use App\Domain\Finance\ValueLabel;

/**
 * One property, one period (L §6). Profitability is not cash flow.
 */
final readonly class PropertyCashFlow
{
    public function __construct(
        public int $grossRentalCents,
        public int $vacancyAdjustedRentalCents,
        public int $operatingExpensesCents,
        public int $netOperatingIncomeCents,
        public int $financingCostCents,
        public int $profitAfterInterestCents,
        public int $bondCapitalCents,
        public int $totalBondPaymentCents,
        public int $netCashFlowCents,
        public int $debtReductionCents,
        public int $otherIncomeCents,
        public int $receivedRentalCents,
        public ValueLabel $label,
    ) {}

    /**
     * Rebuild a period from stored figures (L §11). Missing keys are zero —
     * the engine never re-derives the formula from these values.
     *
     * @param  array<string, mixed>  $figures
     */
    public static function fromStoredFigures(array $figures, ValueLabel $label): self
    {
        return new self(
            (int) ($figures['gross_rental_cents'] ?? 0),
            (int) ($figures['vacancy_adjusted_rental_cents'] ?? 0),
            (int) ($figures['operating_expenses_cents'] ?? 0),
            (int) ($figures['net_operating_income_cents'] ?? 0),
            (int) ($figures['financing_cost_cents'] ?? 0),
            (int) ($figures['profit_after_interest_cents'] ?? 0),
            (int) ($figures['bond_capital_cents'] ?? 0),
            (int) ($figures['total_bond_payment_cents'] ?? 0),
            (int) ($figures['net_cash_flow_cents'] ?? 0),
            (int) ($figures['debt_reduction_cents'] ?? 0),
            (int) ($figures['other_income_cents'] ?? 0),
            (int) ($figures['received_rental_cents'] ?? 0),
            $label,
        );
    }
}
