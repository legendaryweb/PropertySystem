<?php

namespace App\Domain\Monitoring;

use App\Domain\Finance\ValueLabel;

final class PerformanceMonitor
{
    public const VERSION = '1';

    /**
     * @return list<Detection>
     */
    public function detect(DetectionFacts $facts): array
    {
        $out = [];
        $hedge = $facts->current->label === ValueLabel::Projected
            ? ' Projected figures are forecasts on the current assumptions.'
            : '';

        if ($facts->current->receivedRentalCents < $facts->contractualRentalCents - $facts->arrearsToleranceCents) {
            $out[] = new Detection(
                'rental_below_expectation',
                ValueLabel::Warning,
                "Received rental {$facts->current->receivedRentalCents}c is below contractual {$facts->contractualRentalCents}c beyond tolerance {$facts->arrearsToleranceCents}c.{$hedge}",
                $facts->current->receivedRentalCents,
                $facts->contractualRentalCents,
            );
        }

        if ($facts->previousCumulativeArrearsCents !== null && $facts->cumulativeArrearsCents > $facts->previousCumulativeArrearsCents) {
            $out[] = new Detection(
                'increasing_arrears',
                ValueLabel::Warning,
                "Cumulative arrears rose from {$facts->previousCumulativeArrearsCents}c to {$facts->cumulativeArrearsCents}c.{$hedge}",
                $facts->cumulativeArrearsCents,
                $facts->previousCumulativeArrearsCents,
            );
        }

        if (
            $facts->categoryBaselineCents !== null
            && $facts->expenseIncreaseMarginCents !== null
            && $facts->categorySpendCents > $facts->categoryBaselineCents + $facts->expenseIncreaseMarginCents
        ) {
            $out[] = new Detection(
                'expense_increase',
                ValueLabel::Warning,
                "Category spend {$facts->categorySpendCents}c exceeds baseline {$facts->categoryBaselineCents}c by more than margin {$facts->expenseIncreaseMarginCents}c.{$hedge}",
                $facts->categorySpendCents,
                $facts->categoryBaselineCents,
            );
        }

        if ($facts->specialLevyRaised) {
            $out[] = new Detection(
                'special_levy',
                ValueLabel::Warning,
                'A special levy has been captured for this period and is reported separately from ordinary levies.',
                $facts->current->operatingExpensesCents,
                0,
            );
        }

        if ($facts->rateChanged) {
            $out[] = new Detection(
                'bond_rate_change',
                ValueLabel::Warning,
                "A bond interest-rate change was recorded in this period. Financing cost is {$facts->current->financingCostCents}c.{$hedge}",
                $facts->current->financingCostCents,
                0,
            );
        }

        if ($facts->statementUnreconciled) {
            $out[] = new Detection(
                'bond_repayment_anomaly',
                ValueLabel::RequiresReview,
                'A bond statement does not reconcile to the reconstructed schedule. The statement is authoritative for the balance; the schedule remains authoritative for the split.',
                0,
                0,
            );
        }

        if ($facts->unexpectedFinancingCost) {
            $out[] = new Detection(
                'unexpected_financing_cost',
                ValueLabel::Warning,
                "Fees, penalties or capitalised costs of {$facts->unexpectedFinancingCents}c appear on a bond statement.{$hedge}",
                $facts->unexpectedFinancingCents,
                0,
            );
        }

        if (count($facts->history) >= 1) {
            $previous = $facts->history[count($facts->history) - 1];
            if ($facts->current->netCashFlowCents < $previous->netCashFlowCents) {
                $crossedZero = $previous->netCashFlowCents >= 0 && $facts->current->netCashFlowCents < 0;
                $out[] = new Detection(
                    'cash_flow_deterioration',
                    ValueLabel::Warning,
                    "Net cash flow declined from {$previous->netCashFlowCents}c to {$facts->current->netCashFlowCents}c"
                    .($crossedZero ? ' and crossed zero' : '').".{$hedge}",
                    $facts->current->netCashFlowCents,
                    $previous->netCashFlowCents,
                );
            }
        }

        if (
            $facts->vacancyDays > $facts->previousVacancyDays
            || ($facts->vacancyAssumptionDays !== null && $facts->vacancyDays > $facts->vacancyAssumptionDays)
        ) {
            $out[] = new Detection(
                'increasing_vacancy',
                ValueLabel::Warning,
                "Vacancy days {$facts->vacancyDays} exceed prior {$facts->previousVacancyDays}"
                .($facts->vacancyAssumptionDays === null ? '' : " or assumption {$facts->vacancyAssumptionDays}")
                .".{$hedge}",
                $facts->vacancyDays,
                $facts->vacancyAssumptionDays ?? $facts->previousVacancyDays,
            );
        }

        if ($facts->minimumNetYieldBps !== null && $facts->netYieldBps < $facts->minimumNetYieldBps) {
            $out[] = new Detection(
                'property_underperformance',
                ValueLabel::Warning,
                "Net yield {$facts->netYieldBps} bps is below the strategy threshold {$facts->minimumNetYieldBps} bps.{$hedge}",
                $facts->netYieldBps,
                $facts->minimumNetYieldBps,
            );
        }

        if ($facts->previousTotalDebtCents !== null && $facts->totalDebtCents > $facts->previousTotalDebtCents && ! $facts->acquisitionThisPeriod) {
            $out[] = new Detection(
                'portfolio_debt_increasing',
                ValueLabel::Warning,
                "Total outstanding debt rose from {$facts->previousTotalDebtCents}c to {$facts->totalDebtCents}c without a corresponding acquisition.{$hedge}",
                $facts->totalDebtCents,
                $facts->previousTotalDebtCents,
            );
        }

        if ($facts->previousMonthsToCapacity !== null && $facts->monthsToCapacity > $facts->previousMonthsToCapacity) {
            $out[] = new Detection(
                'acquisition_capacity_decreasing',
                ValueLabel::Warning,
                "Projected months-to-capacity rose from {$facts->previousMonthsToCapacity} to {$facts->monthsToCapacity} on the current assumptions.",
                $facts->monthsToCapacity,
                $facts->previousMonthsToCapacity,
            );
        }

        if ($facts->staleInputs) {
            $out[] = new Detection(
                'stale_inputs',
                ValueLabel::RequiresReview,
                'A valuation, statement or lease is older than its freshness window.',
                0,
                0,
            );
        }

        return $out;
    }
}
