<?php

namespace App\Domain\Risk;

class RiskEngine
{
    public const VERSION = '1.0.0';

    /**
     * @param  array<string, float>  $categoryScores  Keys are RiskCategory values (0-100, higher = more risk)
     * @param  array<string, string>  $trends
     */
    public function calculate(array $categoryScores, array $trends = [], float $confidence = 0.5): RiskResult
    {
        $factors = [];
        $weightedSum = 0.0;
        $totalWeight = 0.0;

        foreach (RiskCategory::cases() as $category) {
            $score = $this->clampScore($categoryScores[$category->value] ?? 50.0);
            $weight = $category->defaultWeight();
            $trend = $trends[$category->value] ?? 'stable';

            $factors[] = new RiskFactor(
                category: $category,
                score: $score,
                description: $this->describeCategory($category, $score),
                trend: $trend,
            );

            $weightedSum += $score * $weight;
            $totalWeight += $weight;
        }

        $overallScore = $totalWeight > 0 ? $weightedSum / $totalWeight : 50.0;
        $overallTrend = $this->aggregateTrend($factors);

        return new RiskResult(
            score: round($overallScore, 4),
            factors: $factors,
            trend: $overallTrend,
            confidence: $this->clampScore($confidence),
        );
    }

    /**
     * @param  array<int, RiskFactor>  $factors
     */
    private function aggregateTrend(array $factors): string
    {
        $increasing = 0;
        $decreasing = 0;

        foreach ($factors as $factor) {
            if ($factor->trend === 'increasing') {
                $increasing++;
            } elseif ($factor->trend === 'decreasing') {
                $decreasing++;
            }
        }

        if ($increasing > $decreasing) {
            return 'increasing';
        }

        if ($decreasing > $increasing) {
            return 'decreasing';
        }

        return 'stable';
    }

    private function describeCategory(RiskCategory $category, float $score): string
    {
        $level = match (true) {
            $score >= 75 => 'high',
            $score >= 50 => 'moderate',
            $score >= 25 => 'low',
            default => 'minimal',
        };

        return ucfirst($category->value).' risk is '.$level;
    }

    private function clampScore(float $value): float
    {
        return max(0, min(100, $value));
    }
}
