<?php

namespace Tests\Unit\Monitoring;

use App\Domain\CashFlow\PropertyCashFlowEngine;
use App\Domain\Finance\ValueLabel;
use App\Domain\Monitoring\DetectionFacts;
use App\Domain\Monitoring\PerformanceMonitor;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\UnitTestCase;

final class PerformanceMonitorTest extends UnitTestCase
{
    #[Test]
    public function all_thirteen_detections_fire_with_the_figures_behind_them(): void
    {
        $v = PmdVectors::CASH_FLOW_L61;
        $current = (new PropertyCashFlowEngine)->compute(
            $v['contractual_rental_cents'],
            0,
            0,
            0,
            400_000,
            $v['bond_interest_cents'],
            $v['bond_capital_cents'],
            0,
            $v['total_bond_payment_cents'],
            ValueLabel::Actual,
            500_000,
        );
        $previous = (new PropertyCashFlowEngine)->compute(
            $v['contractual_rental_cents'],
            0,
            0,
            0,
            $v['operating_expenses_cents'],
            $v['bond_interest_cents'],
            $v['bond_capital_cents'],
            0,
            $v['total_bond_payment_cents'],
            ValueLabel::Actual,
        );

        $detections = (new PerformanceMonitor)->detect(new DetectionFacts(
            current: $current,
            contractualRentalCents: 950_000,
            arrearsToleranceCents: 0,
            cumulativeArrearsCents: 1_200_000,
            previousCumulativeArrearsCents: 400_000,
            categorySpendCents: 400_000,
            categoryBaselineCents: 310_000,
            expenseIncreaseMarginCents: 10_000,
            specialLevyRaised: true,
            rateChanged: true,
            statementUnreconciled: true,
            unexpectedFinancingCost: true,
            unexpectedFinancingCents: 15_000,
            vacancyDays: 40,
            previousVacancyDays: 10,
            vacancyAssumptionDays: 14,
            netYieldBps: 400,
            minimumNetYieldBps: 700,
            totalDebtCents: 90_000_000,
            previousTotalDebtCents: 84_000_000,
            acquisitionThisPeriod: false,
            monthsToCapacity: 8,
            previousMonthsToCapacity: 5,
            staleInputs: true,
            history: [$previous],
        ));

        $codes = array_map(fn ($d) => $d->code, $detections);
        $this->assertSame([
            'rental_below_expectation',
            'increasing_arrears',
            'expense_increase',
            'special_levy',
            'bond_rate_change',
            'bond_repayment_anomaly',
            'unexpected_financing_cost',
            'cash_flow_deterioration',
            'increasing_vacancy',
            'property_underperformance',
            'portfolio_debt_increasing',
            'acquisition_capacity_decreasing',
            'stale_inputs',
        ], $codes);

        $this->assertSame(500_000, $detections[0]->actualCents);
        $this->assertSame(950_000, $detections[0]->thresholdCents);
        $this->assertStringContainsString('500000c', $detections[0]->wording);
        $this->assertSame('REQUIRES REVIEW', $detections[5]->label->value);
        $this->assertSame('REQUIRES REVIEW', $detections[12]->label->value);
    }

    #[Test]
    public function unpaid_received_rental_fires_even_when_vacancy_adjusted_stays_contractual(): void
    {
        $v = PmdVectors::CASH_FLOW_L61;
        $paidInFull = (new PropertyCashFlowEngine)->compute(
            $v['contractual_rental_cents'],
            0,
            0,
            450_000,
            $v['operating_expenses_cents'],
            $v['bond_interest_cents'],
            $v['bond_capital_cents'],
            0,
            $v['total_bond_payment_cents'],
            ValueLabel::Actual,
            $v['contractual_rental_cents'],
        );
        $partial = (new PropertyCashFlowEngine)->compute(
            $v['contractual_rental_cents'],
            0,
            0,
            0,
            $v['operating_expenses_cents'],
            $v['bond_interest_cents'],
            $v['bond_capital_cents'],
            0,
            $v['total_bond_payment_cents'],
            ValueLabel::Actual,
            500_000,
        );

        $blank = new DetectionFacts(
            current: $paidInFull,
            contractualRentalCents: 950_000,
            arrearsToleranceCents: 0,
            cumulativeArrearsCents: 0,
            previousCumulativeArrearsCents: null,
            categorySpendCents: 0,
            categoryBaselineCents: null,
            expenseIncreaseMarginCents: null,
            specialLevyRaised: false,
            rateChanged: false,
            statementUnreconciled: false,
            unexpectedFinancingCost: false,
            unexpectedFinancingCents: 0,
            vacancyDays: 0,
            previousVacancyDays: 0,
            vacancyAssumptionDays: null,
            netYieldBps: 800,
            minimumNetYieldBps: null,
            totalDebtCents: 84_000_000,
            previousTotalDebtCents: null,
            acquisitionThisPeriod: false,
            monthsToCapacity: 0,
            previousMonthsToCapacity: null,
            staleInputs: false,
            history: [],
        );

        $noArrears = (new PerformanceMonitor)->detect($blank);
        $this->assertSame([], array_map(fn ($d) => $d->code, $noArrears));
        $this->assertSame(500_000, $paidInFull->vacancyAdjustedRentalCents);

        $arrears = (new PerformanceMonitor)->detect(new DetectionFacts(
            current: $partial,
            contractualRentalCents: 950_000,
            arrearsToleranceCents: 0,
            cumulativeArrearsCents: 450_000,
            previousCumulativeArrearsCents: null,
            categorySpendCents: 0,
            categoryBaselineCents: null,
            expenseIncreaseMarginCents: null,
            specialLevyRaised: false,
            rateChanged: false,
            statementUnreconciled: false,
            unexpectedFinancingCost: false,
            unexpectedFinancingCents: 0,
            vacancyDays: 0,
            previousVacancyDays: 0,
            vacancyAssumptionDays: null,
            netYieldBps: 800,
            minimumNetYieldBps: null,
            totalDebtCents: 84_000_000,
            previousTotalDebtCents: null,
            acquisitionThisPeriod: false,
            monthsToCapacity: 0,
            previousMonthsToCapacity: null,
            staleInputs: false,
            history: [],
        ));
        $this->assertSame(['rental_below_expectation'], array_map(fn ($d) => $d->code, $arrears));
        $this->assertSame(500_000, $arrears[0]->actualCents);
        $this->assertSame(950_000, $partial->vacancyAdjustedRentalCents);
    }
}
