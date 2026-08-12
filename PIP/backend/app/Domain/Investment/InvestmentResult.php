<?php

namespace App\Domain\Investment;

final readonly class InvestmentResult
{
    /**
     * @param  array<string, float>  $breakdown
     */
    public function __construct(
        public float $score,
        public array $breakdown,
        public float $confidence,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'score' => round($this->score, 4),
            'breakdown' => array_map(fn (float $v) => round($v, 4), $this->breakdown),
            'confidence' => round($this->confidence, 4),
        ];
    }
}
