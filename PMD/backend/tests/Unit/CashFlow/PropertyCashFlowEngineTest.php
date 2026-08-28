<?php

namespace Tests\Unit\CashFlow;

use App\Domain\CashFlow\PropertyCashFlow;
use App\Domain\CashFlow\PropertyCashFlowEngine;
use App\Domain\Finance\PeriodKind;
use App\Domain\Finance\ValueLabel;
use App\Domain\Period\PeriodBuilder;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\MoneyAssertions;
use Tests\Support\UnitTestCase;

final class PropertyCashFlowEngineTest extends UnitTestCase
{
    use MoneyAssertions;

    #[Test]
    public function l_6_1_is_profitable_and_cash_flow_negative_in_the_same_period(): void
    {
        $v = PmdVectors::CASH_FLOW_L61;
        $flow = (new PropertyCashFlowEngine)->compute(
            $v['contractual_rental_cents'],
            $v['other_income_cents'],
            $v['vacancy_cents'],
            $v['unrecoverable_arrears_cents'],
            $v['operating_expenses_cents'],
            $v['bond_interest_cents'],
            $v['bond_capital_cents'],
            $v['additional_capital_cents'],
            $v['total_bond_payment_cents'],
            ValueLabel::Actual,
        );

        $input = 'L §6.1: rent R9,500; opex R3,100; interest R5,900; capital R1,400';
        $rule = 'PropertyCashFlowEngine v1';
        $this->assertCents($v['noi_cents'], $flow->netOperatingIncomeCents, 'NOI', $input, $rule);
        $this->assertCents($v['profit_cents'], $flow->profitAfterInterestCents, 'profit after interest', $input, $rule);
        $this->assertCents($v['net_cash_flow_cents'], $flow->netCashFlowCents, 'net cash flow', $input, $rule);
        $this->assertGreaterThan(0, $flow->profitAfterInterestCents);
        $this->assertLessThan(0, $flow->netCashFlowCents);
        $this->assertSame(ValueLabel::Actual, $flow->label);
    }

    #[Test]
    public function stored_period_figures_reconstitute_the_same_l61_cents(): void
    {
        $v = PmdVectors::CASH_FLOW_L61;
        $flow = (new PropertyCashFlowEngine)->compute(
            $v['contractual_rental_cents'],
            $v['other_income_cents'],
            $v['vacancy_cents'],
            $v['unrecoverable_arrears_cents'],
            $v['operating_expenses_cents'],
            $v['bond_interest_cents'],
            $v['bond_capital_cents'],
            $v['additional_capital_cents'],
            $v['total_bond_payment_cents'],
            ValueLabel::Actual,
        );
        $snapshot = (new PeriodBuilder)->month(
            new DateTimeImmutable('2026-01-01'),
            PeriodKind::Current,
            $flow,
            PropertyCashFlowEngine::VERSION,
        );
        $restored = PropertyCashFlow::fromStoredFigures($snapshot->figures, $snapshot->label);

        $input = 'L §6.1 stored figures round-trip';
        $rule = 'PropertyCashFlow::fromStoredFigures';
        $this->assertCents($v['noi_cents'], $restored->netOperatingIncomeCents, 'NOI', $input, $rule);
        $this->assertCents($v['profit_cents'], $restored->profitAfterInterestCents, 'profit after interest', $input, $rule);
        $this->assertCents($v['net_cash_flow_cents'], $restored->netCashFlowCents, 'net cash flow', $input, $rule);
        $this->assertSame(ValueLabel::Actual, $restored->label);
    }
}
