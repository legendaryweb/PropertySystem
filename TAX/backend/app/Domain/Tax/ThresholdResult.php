<?php

namespace App\Domain\Tax;

/**
 * The result of comparing a projected amount against a configurable threshold
 * (K §8). Carries the amount, the percentage, the status and the required
 * hedged wording — "current and configured", never eternal.
 */
final class ThresholdResult
{
    public function __construct(
        public readonly int $amountCents,
        public readonly int $thresholdCents,
        public readonly float $percentage,
        public readonly ThresholdStatus $status,
    ) {}

    /**
     * Percentage for display, including the sign: one decimal place, trailing
     * zeros trimmed so 90.0% renders "90%" and 96.7% renders "96.7%".
     */
    public function percentageLabel(): string
    {
        return rtrim(rtrim(number_format($this->percentage, 1), '0'), '.').'%';
    }

    /**
     * The K §8 shape: amount, percentage, and the fact that the threshold is
     * *current* and *configured*, never a permanent number.
     */
    public function wording(string $subject, string $thresholdLabel): string
    {
        return sprintf(
            'Projected %s is R%s. %s of the current %s is projected to be utilised.',
            $subject,
            Money::formatted($this->amountCents),
            $this->percentageLabel(),
            $thresholdLabel,
        );
    }
}
