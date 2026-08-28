<?php

namespace Tests\Unit\Scenario;

use App\Domain\Finance\ValueLabel;
use App\Domain\Scenario\ScenarioEngine;
use App\Domain\Scenario\ScenarioFamily;
use App\Domain\Scenario\ScenarioInput;
use App\Domain\Scenario\ScenarioModification;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\MoneyAssertions;
use Tests\Support\UnitTestCase;

final class ScenarioEngineTest extends UnitTestCase
{
    use MoneyAssertions;

    #[Test]
    public function a_rental_increase_scenario_does_not_mutate_the_base_actual(): void
    {
        $v = PmdVectors::CASH_FLOW_L61;
        $base = new ScenarioInput(
            $v['contractual_rental_cents'],
            $v['other_income_cents'],
            $v['vacancy_cents'],
            $v['unrecoverable_arrears_cents'],
            $v['operating_expenses_cents'],
            $v['bond_interest_cents'],
            $v['bond_capital_cents'],
            $v['additional_capital_cents'],
            $v['total_bond_payment_cents'],
        );

        $result = (new ScenarioEngine)->run($base, [
            new ScenarioModification(ScenarioFamily::Rental, 'contractual_rental', 50_000),
        ]);

        $this->assertSame(ValueLabel::Actual, $result->base->label);
        $this->assertSame(ValueLabel::Projected, $result->modified->label);
        $this->assertCents($v['profit_cents'], $result->base->profitAfterInterestCents, 'base profit unchanged', 'L §6.1 + R500 rental increase scenario', 'ScenarioEngine v1');
        $this->assertCents($v['net_cash_flow_cents'], $result->base->netCashFlowCents, 'base cash flow unchanged', 'L §6.1 + R500 rental increase scenario', 'ScenarioEngine v1');
        $this->assertSame(100_000, $result->modified->profitAfterInterestCents);
        $this->assertSame(-40_000, $result->modified->netCashFlowCents);
        $this->assertSame($v['contractual_rental_cents'], $base->contractualRentalCents);
    }

    #[Test]
    public function an_expense_increase_leaves_the_base_actual_untouched(): void
    {
        $v = PmdVectors::CASH_FLOW_L61;
        $base = new ScenarioInput(
            $v['contractual_rental_cents'],
            $v['other_income_cents'],
            $v['vacancy_cents'],
            $v['unrecoverable_arrears_cents'],
            $v['operating_expenses_cents'],
            $v['bond_interest_cents'],
            $v['bond_capital_cents'],
            $v['additional_capital_cents'],
            $v['total_bond_payment_cents'],
        );

        $result = (new ScenarioEngine)->run($base, [
            new ScenarioModification(ScenarioFamily::Expense, 'operating_expenses', 20_000),
        ]);

        $this->assertCents($v['profit_cents'], $result->base->profitAfterInterestCents, 'base profit unchanged', 'L §6.1 + R200 opex scenario', 'ScenarioEngine v1');
        $this->assertCents($v['net_cash_flow_cents'], $result->base->netCashFlowCents, 'base cash flow unchanged', 'L §6.1 + R200 opex scenario', 'ScenarioEngine v1');
        $this->assertSame(30_000, $result->modified->profitAfterInterestCents);
        $this->assertSame(-110_000, $result->modified->netCashFlowCents);
        $this->assertSame(ValueLabel::Projected, $result->modified->label);
    }

    #[Test]
    public function additional_bond_capital_changes_cash_flow_not_profit(): void
    {
        $v = PmdVectors::CASH_FLOW_L61;
        $base = new ScenarioInput(
            $v['contractual_rental_cents'],
            $v['other_income_cents'],
            $v['vacancy_cents'],
            $v['unrecoverable_arrears_cents'],
            $v['operating_expenses_cents'],
            $v['bond_interest_cents'],
            $v['bond_capital_cents'],
            $v['additional_capital_cents'],
            $v['total_bond_payment_cents'],
        );

        $result = (new ScenarioEngine)->run($base, [
            new ScenarioModification(ScenarioFamily::Bond, 'additional_capital', 50_000),
            new ScenarioModification(ScenarioFamily::Bond, 'total_bond_payment', 50_000),
        ]);

        $this->assertCents($v['profit_cents'], $result->modified->profitAfterInterestCents, 'profit ignores extra capital', 'L §6.1 + R500 extra capital', 'ScenarioEngine v1');
        $this->assertSame(-140_000, $result->modified->netCashFlowCents);
        $this->assertSame(190_000, $result->modified->debtReductionCents);
        $this->assertCents($v['profit_cents'], $result->base->profitAfterInterestCents, 'base profit unchanged', 'L §6.1 + R500 extra capital', 'ScenarioEngine v1');
    }

    #[Test]
    public function an_acquisition_required_capital_is_not_mixed_into_noi(): void
    {
        $v = PmdVectors::CASH_FLOW_L61;
        $base = new ScenarioInput(
            $v['contractual_rental_cents'],
            $v['other_income_cents'],
            $v['vacancy_cents'],
            $v['unrecoverable_arrears_cents'],
            $v['operating_expenses_cents'],
            $v['bond_interest_cents'],
            $v['bond_capital_cents'],
            $v['additional_capital_cents'],
            $v['total_bond_payment_cents'],
        );

        $result = (new ScenarioEngine)->run($base, [
            new ScenarioModification(ScenarioFamily::Acquisition, 'required_capital', 25_400_000),
            new ScenarioModification(ScenarioFamily::Acquisition, 'contractual_rental', 950_000),
        ]);

        $this->assertSame(25_400_000, $result->requiredCapitalCents);
        $this->assertSame(1_000_000, $result->modified->profitAfterInterestCents);
        $this->assertSame(860_000, $result->modified->netCashFlowCents);
        $this->assertCents($v['profit_cents'], $result->base->profitAfterInterestCents, 'base profit unchanged', 'L §6.1 + new unit rental and required capital', 'ScenarioEngine v1');
        $this->assertSame($v['operating_expenses_cents'], $result->modified->operatingExpensesCents);
    }
}
