<?php

namespace App\Domain\Strategy;

final readonly class StrategyEvaluation
{
    public function __construct(
        public StrategyRuleKey $key,
        public StrategyStatus $status,
        public int $threshold,
        public int $actual,
        public string $wording,
    ) {}
}
