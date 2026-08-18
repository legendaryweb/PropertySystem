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
