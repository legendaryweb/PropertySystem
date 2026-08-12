<?php

namespace App\Domain\Risk;

final readonly class RiskResult
{
    /**
     * @param  array<int, RiskFactor>  $factors
     */
    public function __construct(
        public float $score,
        public array $factors,
        public string $trend,
        public float $confidence,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'score' => round($this->score, 4),
            'factors' => array_map(fn (RiskFactor $f) => $f->toArray(), $this->factors),
            'trend' => $this->trend,
            'confidence' => round($this->confidence, 4),
        ];
    }
}
