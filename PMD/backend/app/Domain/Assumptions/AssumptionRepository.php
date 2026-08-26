<?php

namespace App\Domain\Assumptions;

use DateTimeImmutable;

interface AssumptionRepository
{
    /**
     * @throws MissingAssumptionException
     */
    public function get(AssumptionKey $key, string $ownershipEntityId, DateTimeImmutable $asAt): ResolvedAssumption;
}
