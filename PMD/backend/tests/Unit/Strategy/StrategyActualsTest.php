<?php

namespace Tests\Unit\Strategy;

use App\Domain\CashFlow\PropertyCashFlowEngine;
use App\Domain\Finance\ValueLabel;
use App\Domain\Portfolio\PortfolioEngine;
use App\Domain\Portfolio\PropertyPosition;
use App\Domain\Strategy\StrategyActuals;
use App\Domain\Strategy\StrategyRuleKey;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class StrategyActualsTest extends UnitTestCase
{
    #[Test]
    public function property_ratios_are_the_pinned_bps_and_omit_ltv_without_a_valuation(): void
    {
        $flow = (new PropertyCashFlowEngine)->compute(
            150_000,
            0,
            0,
            0,
            100_000,
            50_000,
            40_000,
            10_000,
            90_000,
            ValueLabel::Actual,
            150_000,
        );
        $actuals = (new StrategyActuals)->forProperty($flow, 6_000_000, 0, 80_000_000, 3);

        $this->assertSame(-40_000, $actuals[StrategyRuleKey::MinimumNetCashFlow->value]);
        $this->assertSame(1_000, $actuals[StrategyRuleKey::MinimumNetYield->value]);
        $this->assertSame(3, $actuals[StrategyRuleKey::VacancyAssumption->value]);
        $this->assertSame(10_000, $actuals[StrategyRuleKey::TargetBondRepayment->value]);
        $this->assertSame(18_000, $actuals[StrategyRuleKey::MaximumDebtService->value]);
        $this->assertArrayNotHasKey(StrategyRuleKey::MaximumLtv->value, $actuals);
        $this->assertArrayNotHasKey(StrategyRuleKey::TargetLtv->value, $actuals);
    }

    #[Test]
    public function portfolio_ltv_is_8000_bps_on_the_pinned_debt_and_valuation(): void
    {
        $flow = (new PropertyCashFlowEngine)->compute(
            500_000,
            0,
            0,
            0,
            100_000,
            50_000,
            40_000,
            0,
            90_000,
            ValueLabel::Actual,
            500_000,
        );
        $portfolio = (new PortfolioEngine)->consolidate(
            'entity-1',
            [new PropertyPosition('p1', 6_000_000, 100_000_000, 80_000_000, $flow, 10_000)],
            ValueLabel::Calculated,
        );
        $actuals = (new StrategyActuals)->forPortfolio($portfolio, 250_000_00);

        $this->assertSame(8_000, $actuals[StrategyRuleKey::MaximumLtv->value]);
        $this->assertSame(8_000, $actuals[StrategyRuleKey::TargetLtv->value]);
        $this->assertSame(250_000_00, $actuals[StrategyRuleKey::MinimumCashReserve->value]);
        $this->assertArrayNotHasKey(StrategyRuleKey::VacancyAssumption->value, $actuals);
    }
}
