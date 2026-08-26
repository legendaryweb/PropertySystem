<?php

namespace App\Domain\Scenario;

use App\Domain\CashFlow\PropertyCashFlow;

final readonly class ScenarioResult
{
    /**
     * @param  list<ScenarioModification>  $modifications
     */
    public function __construct(
        public PropertyCashFlow $base,
        public PropertyCashFlow $modified,
        public array $modifications,
        public int $requiredCapitalCents = 0,
    ) {}
}
