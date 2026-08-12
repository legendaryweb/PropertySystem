<?php

namespace App\Domain\Investment;

class InvestmentEngine
{
    public const VERSION = '1.0.0';

    /** @var array<string, float> */
    private const WEIGHTS = [
        'yield' => 0.30,
        'cash_flow' => 0.20,
        'risk_adjusted' => 0.20,
        'location' => 0.10,
        'growth' => 0.10,
        'liquidity' => 0.10,
    ];

    public function calculate(InvestmentInputs $inputs): InvestmentResult
    {
        $yieldScore = $this->scoreYield($inputs->netYield);
        $cashFlowScore = $this->scoreCashFlow($inputs->monthlyCashFlow);
        $riskAdjusted = $this->scoreRiskAdjusted($yieldScore, $inputs->riskScore);
        $locationScore = $this->clamp($inputs->locationScore);
        $growthScore = $this->clamp($inputs->growthPotential);
        $liquidityScore = $this->clamp($inputs->liquidityScore);

        $breakdown = [
            'yield' => $yieldScore,
            'cash_flow' => $cashFlowScore,
            'risk_adjusted' => $riskAdjusted,
            'location' => $locationScore,
            'growth' => $growthScore,
            'liquidity' => $liquidityScore,
        ];

        $score = 0.0;
        foreach (self::WEIGHTS as $key => $weight) {
            $score += ($breakdown[$key] ?? 0) * $weight;
        }

        return new InvestmentResult(
            score: round($score, 4),
            breakdown: $breakdown,
            confidence: $this->clamp($inputs->confidence * 100) / 100,
        );
    }

    private function scoreYield(float $netYield): float
    {
        return $this->clamp($netYield * 10);
    }

    private function scoreCashFlow(float $monthlyCashFlow): float
    {
        if ($monthlyCashFlow <= 0) {
            return max(0, 50 + ($monthlyCashFlow / 100));
        }

        return $this->clamp(50 + ($monthlyCashFlow / 200));
    }

    private function scoreRiskAdjusted(float $yieldScore, float $riskScore): float
    {
        $riskPenalty = $riskScore / 100;

        return $this->clamp($yieldScore * (1 - ($riskPenalty * 0.5)));
    }

    private function clamp(float $value): float
    {
        return max(0, min(100, $value));
    }
}
