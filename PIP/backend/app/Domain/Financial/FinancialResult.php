<?php

namespace App\Domain\Financial;

final readonly class FinancialResult
{
    public function __construct(
        public float $grossYield,
        public float $netYield,
        public float $monthlyBond,
        public float $transferCosts,
        public float $monthlyCashFlow,
        public float $roi,
        public float $roe,
        public ?float $irr,
        public ?float $npv,
        public float $annualRent,
        public float $annualCosts,
        public float $equity,
    ) {}

    /**
     * @return array<string, float|null>
     */
    public function toArray(): array
    {
        return [
            'gross_yield' => round($this->grossYield, 4),
            'net_yield' => round($this->netYield, 4),
            'monthly_bond' => round($this->monthlyBond, 2),
            'transfer_costs' => round($this->transferCosts, 2),
            'monthly_cash_flow' => round($this->monthlyCashFlow, 2),
            'roi' => round($this->roi, 4),
            'roe' => round($this->roe, 4),
            'irr' => $this->irr === null ? null : round($this->irr, 4),
            'npv' => $this->npv === null ? null : round($this->npv, 2),
            'annual_rent' => round($this->annualRent, 2),
            'annual_costs' => round($this->annualCosts, 2),
            'equity' => round($this->equity, 2),
        ];
    }
}
