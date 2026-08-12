<?php

namespace App\Domain\Investment;

final readonly class InvestmentInputs
{
    public function __construct(
        public float $netYield,
        public float $grossYield,
        public float $monthlyCashFlow,
        public float $riskScore,
        public float $locationScore = 50.0,
        public float $growthPotential = 50.0,
        public float $liquidityScore = 50.0,
        public float $confidence = 0.5,
    ) {}

    /**
     * @return array<string, float>
     */
    public function toArray(): array
    {
        return [
            'net_yield' => $this->netYield,
            'gross_yield' => $this->grossYield,
            'monthly_cash_flow' => $this->monthlyCashFlow,
            'risk_score' => $this->riskScore,
            'location_score' => $this->locationScore,
            'growth_potential' => $this->growthPotential,
            'liquidity_score' => $this->liquidityScore,
            'confidence' => $this->confidence,
        ];
    }
}
