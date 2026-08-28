<?php

namespace App\Domain\Scenario;

final readonly class ScenarioModification
{
    public function __construct(
        public ScenarioFamily $family,
        public string $field,
        public int $deltaCents,
    ) {}
}
