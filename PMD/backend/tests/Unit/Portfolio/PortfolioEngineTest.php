<?php

namespace Tests\Unit\Portfolio;

use App\Domain\CashFlow\PropertyCashFlowEngine;
use App\Domain\Finance\ValueLabel;
use App\Domain\Portfolio\PortfolioEngine;
use App\Domain\Portfolio\PropertyPosition;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\UnitTestCase;

final class PortfolioEngineTest extends UnitTestCase
{
    #[Test]
    public function a_partial_share_does_not_count_the_whole_property(): void
    {
        $v = PmdVectors::CASH_FLOW_L61;
        $flow = (new PropertyCashFlowEngine)->compute(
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

        $position = new PropertyPosition('prop-1', 109_400_000, 125_000_000, 84_000_000, $flow, 5_000);
        $portfolio = (new PortfolioEngine)->consolidate('entity-1', [$position], ValueLabel::Calculated);

        $this->assertSame(54_700_000, $portfolio->totalAcquisitionCostCents);
        $this->assertSame(62_500_000, $portfolio->totalValuationCents);
        $this->assertSame(42_000_000, $portfolio->totalDebtCents);
        $this->assertSame(11_406, $portfolio->debtServiceBps);
        $this->assertSame(['prop-1'], $portfolio->includedPropertyIds);
    }
}
