<?php

namespace App\Domain\Risk;

final readonly class RiskFactor
{
    public function __construct(
        public RiskCategory $category,
        public float $score,
        public string $description,
        public string $trend = 'stable',
        public ?float $weight = null,
    ) {}

    public function weight(): float
    {
        return $this->weight ?? $this->category->defaultWeight();
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'category' => $this->category->value,
            'score' => round($this->score, 4),
            'description' => $this->description,
            'trend' => $this->trend,
            'weight' => round($this->weight(), 4),
        ];
    }
}
