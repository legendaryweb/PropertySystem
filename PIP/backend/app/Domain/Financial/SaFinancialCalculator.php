<?php

namespace App\Domain\Financial;

use App\Contracts\FinancialCalculatorInterface;

class SaFinancialCalculator implements FinancialCalculatorInterface
{
    public const VERSION = '1.0.0';

    public function calculate(FinancialInputs $inputs): FinancialResult
    {
        $annualRent = $inputs->monthlyRent * 12;
        $effectiveRent = $annualRent * (1 - ($inputs->vacancyPercent / 100));

        $principal = max(0, $inputs->purchasePrice - $inputs->deposit);
        $monthlyBond = $this->monthlyBondPayment($principal, $inputs->bondRateAnnual, $inputs->bondTermYears);

        $maintenance = $effectiveRent * ($inputs->maintenancePercent / 100);
        $management = $effectiveRent * ($inputs->managementPercent / 100);

        // Vacancy is applied exactly once, by reducing effective rent above.
        // It is NOT added again as a cost line here: vacancy is foregone income,
        // not an operating cost, and double-counting it understates net yield.
        $annualCosts = ($inputs->monthlyLevies * 12)
            + ($inputs->monthlyRates * 12)
            + ($inputs->monthlyInsurance * 12)
            + ($monthlyBond * 12)
            + $maintenance
            + $management;

        $monthlyCashFlow = ($effectiveRent / 12)
            - $inputs->monthlyLevies
            - $inputs->monthlyRates
            - $inputs->monthlyInsurance
            - $monthlyBond
            - ($maintenance / 12)
            - ($management / 12);

        $grossYield = $inputs->purchasePrice > 0
            ? ($annualRent / $inputs->purchasePrice) * 100
            : 0;

        $netYield = $inputs->purchasePrice > 0
            ? (($effectiveRent - ($annualCosts - ($monthlyBond * 12))) / $inputs->purchasePrice) * 100
            : 0;

        $equity = $inputs->purchasePrice - $principal;
        $annualCashFlow = $monthlyCashFlow * 12;

        $roi = $inputs->purchasePrice > 0
            ? ($annualCashFlow / $inputs->purchasePrice) * 100
            : 0;

        $roe = $equity > 0
            ? ($annualCashFlow / $equity) * 100
            : 0;

        $transferCosts = $this->transferCosts($inputs->purchasePrice, $inputs->entityType);
        $cashFlows = $this->projectCashFlows($monthlyCashFlow, $inputs->bondTermYears * 12);
        $irr = $this->irr($cashFlows);
        $npv = $this->npv($cashFlows, $inputs->discountRate / 100 / 12);

        return new FinancialResult(
            grossYield: $grossYield,
            netYield: $netYield,
            monthlyBond: $monthlyBond,
            transferCosts: $transferCosts,
            monthlyCashFlow: $monthlyCashFlow,
            roi: $this->clampPercent($roi),
            roe: $this->clampPercent($roe),
            irr: $this->clampPercent($irr),
            npv: max(min($npv, 999999999999.99), -999999999999.99),
            annualRent: $annualRent,
            annualCosts: $annualCosts,
            equity: $equity,
        );
    }

    /**
     * @param  array<string, FinancialInputs>  $scenarios
     * @return array<string, array<string, float|int>>
     */
    public function calculateScenarios(array $scenarios): array
    {
        $results = [];

        foreach ($scenarios as $label => $inputs) {
            $results[$label] = $this->calculate($inputs)->toArray();
        }

        return $results;
    }

    public function monthlyBondPayment(float $principal, float $annualRate, int $years): float
    {
        if ($principal <= 0 || $years <= 0) {
            return 0;
        }

        $monthlyRate = $annualRate / 100 / 12;
        $months = $years * 12;

        if ($monthlyRate === 0.0) {
            return $principal / $months;
        }

        return $principal * ($monthlyRate * (1 + $monthlyRate) ** $months)
            / ((1 + $monthlyRate) ** $months - 1);
    }

    public function transferCosts(float $price, string $entityType): float
    {
        // Transfer Duty Act 40 of 1949 s 2(1)(b) as amended by Rates and
        // Monetary Amounts Act 3 of 2026 (GG 54446), effective 1 April 2025.
        // POPS-25 SARS pack, retrieved 2026-08-18.
        $transferDuty = match (true) {
            $price <= 1_210_000 => 0.0,
            $price <= 1_663_800 => ($price - 1_210_000) * 0.03,
            $price <= 2_329_300 => 13_614 + (($price - 1_663_800) * 0.06),
            $price <= 2_994_800 => 53_544 + (($price - 2_329_300) * 0.08),
            $price <= 13_310_000 => 106_784 + (($price - 2_994_800) * 0.11),
            default => 1_241_456 + (($price - 13_310_000) * 0.13),
        };

        $conveyancing = max(8_000, $price * 0.01);
        $registration = 1_500;
        $vat = $entityType === 'company' ? $conveyancing * 0.15 : 0;

        return $transferDuty + $conveyancing + $registration + $vat;
    }

    /**
     * @return array<int, float>
     */
    private function projectCashFlows(float $monthlyCashFlow, int $months): array
    {
        $flows = [-50_000];

        for ($i = 0; $i < $months; $i++) {
            $flows[] = $monthlyCashFlow;
        }

        return $flows;
    }

    /**
     * @param  array<int, float>  $cashFlows
     */
    private function irr(array $cashFlows): float
    {
        $rate = 0.01;
        $maxIterations = 100;
        $tolerance = 0.0001;

        for ($i = 0; $i < $maxIterations; $i++) {
            $npv = 0;
            $derivative = 0;

            foreach ($cashFlows as $period => $flow) {
                $denominator = (1 + $rate) ** $period;
                $npv += $flow / $denominator;
                if ($period > 0) {
                    $derivative -= $period * $flow / ((1 + $rate) ** ($period + 1));
                }
            }

            if (abs($derivative) < 1e-10) {
                break;
            }

            $newRate = $rate - ($npv / $derivative);

            if (! is_finite($newRate) || $newRate < -0.99 || $newRate > 10) {
                return 0;
            }

            if (abs($newRate - $rate) < $tolerance) {
                return $this->clampPercent($newRate * 12 * 100);
            }

            $rate = $newRate;
        }

        return $this->clampPercent($rate * 12 * 100);
    }

    private function clampPercent(float $value): float
    {
        if (! is_finite($value)) {
            return 0;
        }

        return max(min($value, 9999.9999), -9999.9999);
    }

    /**
     * @param  array<int, float>  $cashFlows
     */
    private function npv(array $cashFlows, float $monthlyDiscountRate): float
    {
        $npv = 0;

        foreach ($cashFlows as $period => $flow) {
            $npv += $flow / ((1 + $monthlyDiscountRate) ** $period);
        }

        return $npv;
    }
}
