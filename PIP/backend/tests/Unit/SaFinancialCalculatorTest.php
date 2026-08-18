<?php

namespace Tests\Unit;

use App\Domain\Financial\FinancialInputs;
use App\Domain\Financial\SaFinancialCalculator;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

class SaFinancialCalculatorTest extends UnitTestCase
{
    private SaFinancialCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new SaFinancialCalculator;
    }

    #[Test]
    public function it_calculates_gross_yield_for_sa_property_fixture(): void
    {
        $inputs = new FinancialInputs(
            purchasePrice: 1_200_000,
            monthlyRent: 9_500,
            deposit: 120_000,
            bondRateAnnual: 10.5,
            bondTermYears: 20,
            monthlyLevies: 2_200,
            monthlyRates: 850,
            monthlyInsurance: 350,
            vacancyPercent: 5,
            maintenancePercent: 5,
            managementPercent: 8,
        );

        $result = $this->calculator->calculate($inputs);

        $this->assertEqualsWithDelta(9.5, $result->grossYield, 0.1);
        $this->assertGreaterThan(0, $result->monthlyBond);
        $this->assertLessThan($inputs->monthlyRent, $result->monthlyCashFlow + $inputs->monthlyLevies);
    }

    #[Test]
    public function net_yield_applies_vacancy_once_and_accounts_for_costs(): void
    {
        // Expected net yield is hand-computed from the canonical cash-flow model in
        // docs/architecture/L-pmd-financial-engine.md §6 (vacancy reduces rental once;
        // operating costs are separate). It is NOT derived from the implementation.
        // Regression for POPS-28 (vacancy double-count).
        //
        //   annual rent          = R9,500 × 12                      = R114,000
        //   effective rent       = R114,000 × (1 − 20%)             = R91,200
        //   levies + rates + ins = (2,200 + 850 + 350) × 12         = R40,800
        //   maintenance          = R91,200 × 5%                     = R4,560
        //   management           = R91,200 × 8%                     = R7,296
        //   net operating income = 91,200 − (40,800 + 4,560 + 7,296) = R38,544
        //   net yield            = 38,544 / 1,200,000 × 100          = 3.212%
        //
        // The old code re-added the R22,800 vacancy loss (114,000 − 91,200) to
        // annual costs, double-counting vacancy and reporting 1.312% instead.
        $inputs = new FinancialInputs(
            purchasePrice: 1_200_000,
            monthlyRent: 9_500,
            deposit: 120_000,
            bondRateAnnual: 10.5,
            bondTermYears: 20,
            monthlyLevies: 2_200,
            monthlyRates: 850,
            monthlyInsurance: 350,
            vacancyPercent: 20,
            maintenancePercent: 5,
            managementPercent: 8,
        );

        $result = $this->calculator->calculate($inputs);

        $this->assertEqualsWithDelta(9.5, $result->grossYield, 0.001);
        $this->assertEqualsWithDelta(3.212, $result->netYield, 0.001);
    }

    #[Test]
    public function it_calculates_monthly_bond_payment(): void
    {
        $payment = $this->calculator->monthlyBondPayment(1_000_000, 10.5, 20);

        $this->assertEqualsWithDelta(9987.0, $payment, 50.0);
    }

    #[Test]
    public function it_calculates_transfer_costs_with_sa_duty_brackets(): void
    {
        $costs = $this->calculator->transferCosts(1_200_000, 'natural_person');

        // R1,200,000 is below the R1,210,000 exemption — duty R0,
        // costs = 1% conveyancing (R12000) + R1500 registration = R13500.
        $this->assertEqualsWithDelta(13_500, $costs, 0.01);
    }

    #[Test]
    public function it_runs_scenario_modelling(): void
    {
        $base = new FinancialInputs(
            purchasePrice: 1_000_000,
            monthlyRent: 8_000,
            deposit: 100_000,
            bondRateAnnual: 10.5,
            bondTermYears: 20,
            monthlyLevies: 1_800,
            monthlyRates: 700,
            monthlyInsurance: 300,
            vacancyPercent: 5,
            maintenancePercent: 5,
            managementPercent: 8,
        );

        $highRate = new FinancialInputs(
            purchasePrice: 1_000_000,
            monthlyRent: 8_000,
            deposit: 100_000,
            bondRateAnnual: 12.5,
            bondTermYears: 20,
            monthlyLevies: 1_800,
            monthlyRates: 700,
            monthlyInsurance: 300,
            vacancyPercent: 5,
            maintenancePercent: 5,
            managementPercent: 8,
        );

        $results = $this->calculator->calculateScenarios([
            'base' => $base,
            'high_rate' => $highRate,
        ]);

        $this->assertArrayHasKey('base', $results);
        $this->assertArrayHasKey('high_rate', $results);
        $this->assertLessThan(
            $results['base']['monthly_cash_flow'],
            $results['high_rate']['monthly_cash_flow']
        );
    }
}
