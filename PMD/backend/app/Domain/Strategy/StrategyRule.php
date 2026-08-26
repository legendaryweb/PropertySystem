<?php

namespace App\Domain\Strategy;

final readonly class StrategyRule
{
    public function __construct(
        public string $id,
        public StrategyRuleKey $key,
        public int $threshold,
        public int $watchBand,
    ) {}
}
