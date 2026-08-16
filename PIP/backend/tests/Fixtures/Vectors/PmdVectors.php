<?php

namespace Tests\Fixtures\Vectors;

/**
 * Deterministic PMD test vectors, seeded from deliverable L and C worked examples.
 *
 * Sources:
 *   - CASH_FLOW_6_1     -> L §6.1   (profitable + cash-flow-negative property)
 *   - BOND_RATE_CHANGE  -> C §6.2b  (0.5% rate rise, followed to its edges)
 *
 * Amounts are integer ZAR cents, rates basis points. Consumed by the PMD
 * financial-engine tests in roadmap Phase 5.0.
 */
final class PmdVectors
{
    /** L §6.1: profitability vs cash flow — a property that earns and costs at once. */
    public const CASH_FLOW_6_1 = [
        'vacancy_adjusted_rental_cents' => 950_000,
        'operating_expenses_cents' => 310_000,
        'net_operating_income_cents' => 640_000,
        'bond_interest_cents' => 590_000,
        'profit_after_interest_cents' => 50_000,
        'bond_capital_repayment_cents' => 140_000,
        'total_bond_payment_cents' => 730_000,
        'net_cash_flow_cents' => -90_000,
    ];

    /** C §6.2b: a 0.5% rate rise on the Villa Sole bond, followed to its edges. */
    public const BOND_RATE_CHANGE = [
        'rate_change_bps' => 50,
        'net_cash_flow_before_cents' => -90_000,
        'net_cash_flow_after_cents' => -115_000,
        'months_to_capacity_before' => 14,
        'months_to_capacity_after' => 17,
        'strategy_before' => 'HEALTHY',
        'strategy_after' => 'WATCH',
    ];

    /**
     * Bond rate-change boundary matrix (C §6.2b): the strategy transition and
     * cash-flow delta are keyed to the rate-change magnitude.
     *
     * @return array<string, array{int, string}>
     */
    public static function strategyTransitions(): array
    {
        return [
            'no change' => [0, 'HEALTHY'],
            '0.25% rise' => [25, 'HEALTHY'],
            '0.5% rise' => [50, 'WATCH'],
        ];
    }

    /**
     * Cash-flow boundary matrix (L §6.1): zero, negative and positive
     * net cash flow must round-trip through integer cents.
     *
     * @return array<string, int>
     */
    public static function cashFlowBoundaries(): array
    {
        return [
            'negative cash flow' => -90_000,
            'break-even cash flow' => 0,
            'positive cash flow' => 150_000,
        ];
    }
}
