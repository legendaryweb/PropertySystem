<?php

namespace Tests\Unit\Acquisition;

use App\Domain\Acquisition\CostBasisCalculator;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\MoneyAssertions;
use Tests\Support\UnitTestCase;

final class CostBasisCalculatorTest extends UnitTestCase
{
    use MoneyAssertions;

    #[Test]
    public function total_acquisition_cost_is_purchase_plus_captured_costs(): void
    {
        $v = PmdVectors::ACQUISITION;
        $basis = (new CostBasisCalculator)->compute(
            $v['purchase_price_cents'],
            $v['deposit_cents'],
            $v['bond_funded_cents'],
            [$v['transfer_cents'], $v['legal_cents'], $v['registration_cents']],
        );

        $input = 'purchase R1,050,000; transfer R21,000; legal R15,000; registration R8,000; bond R840,000';
        $this->assertCents($v['total_acquisition_cost_cents'], $basis->totalAcquisitionCostCents, 'total acquisition cost', $input, 'CostBasisCalculator v1');
        $this->assertCents($v['actual_capital_invested_cents'], $basis->actualCapitalInvestedCents, 'actual capital invested', $input, 'CostBasisCalculator v1');
    }
}
