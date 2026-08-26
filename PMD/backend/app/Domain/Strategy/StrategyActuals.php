<?php

namespace App\Domain\Strategy;

use App\Domain\CashFlow\PropertyCashFlow;
use App\Domain\Portfolio\PortfolioPosition;

/**
 * Maps captured figures onto the L §8 rule keys. A missing ratio is omitted so
 * the engine reports REQUIRES REVIEW instead of inventing a zero.
 */
final class StrategyActuals
{
    /**
     * @return array<string, int>
     */
    public function forProperty(
        PropertyCashFlow $flow,
        int $acquisitionCostCents,
        int $valuationCents,
        int $outstandingDebtCents,
        int $vacancyDays,
    ): array {
        $actuals = [
            StrategyRuleKey::MinimumNetCashFlow->value => $flow->netCashFlowCents,
            StrategyRuleKey::VacancyAssumption->value => $vacancyDays,
            StrategyRuleKey::TargetBondRepayment->value => $flow->debtReductionCents - $flow->bondCapitalCents,
        ];
        if ($acquisitionCostCents > 0) {
            $actuals[StrategyRuleKey::MinimumNetYield->value] = intdiv(
                $flow->netOperatingIncomeCents * 12 * 10_000,
                $acquisitionCostCents,
            );
        }
        if ($valuationCents > 0) {
            $ltv = intdiv($outstandingDebtCents * 10_000, $valuationCents);
            $actuals[StrategyRuleKey::TargetLtv->value] = $ltv;
            $actuals[StrategyRuleKey::MaximumLtv->value] = $ltv;
        }
        if ($flow->netOperatingIncomeCents > 0) {
            $actuals[StrategyRuleKey::MaximumDebtService->value] = intdiv(
                $flow->totalBondPaymentCents * 10_000,
                $flow->netOperatingIncomeCents,
            );
        }

        return $actuals;
    }

    /**
     * @return array<string, int>
     */
    public function forPortfolio(PortfolioPosition $portfolio, ?int $availableCashCents): array
    {
        $actuals = [
            StrategyRuleKey::MinimumNetCashFlow->value => $portfolio->totalCashFlowCents,
        ];
        if ($portfolio->totalAcquisitionCostCents > 0) {
            $actuals[StrategyRuleKey::MinimumNetYield->value] = $portfolio->netYieldBps;
        }
        if ($portfolio->totalValuationCents > 0) {
            $actuals[StrategyRuleKey::TargetLtv->value] = $portfolio->ltvBps;
            $actuals[StrategyRuleKey::MaximumLtv->value] = $portfolio->ltvBps;
        }
        if ($portfolio->totalNoiCents > 0) {
            $actuals[StrategyRuleKey::MaximumDebtService->value] = $portfolio->debtServiceBps;
        }
        if ($availableCashCents !== null) {
            $actuals[StrategyRuleKey::MinimumCashReserve->value] = $availableCashCents;
            $actuals[StrategyRuleKey::MaintenanceReserve->value] = $availableCashCents;
            $actuals[StrategyRuleKey::TargetDeposit->value] = $availableCashCents;
            $actuals[StrategyRuleKey::AcquisitionCostReserve->value] = $availableCashCents;
        }

        return $actuals;
    }
}
