<?php

namespace App\Services;

use App\Domain\Assumptions\AssumptionKey;
use App\Domain\Assumptions\AssumptionRepository;
use App\Domain\Assumptions\MissingAssumptionException;
use App\Domain\Capacity\AcquisitionCapacity;
use App\Domain\Capacity\AcquisitionCapacityEngine;
use DateTimeImmutable;

/**
 * Resolves L §9 inputs from versioned assumptions. Missing rows throw; the
 * dashboard may swallow that, but GET /capacity must not invent cash figures.
 */
final class AcquisitionCapacityService
{
    public function __construct(
        private readonly AssumptionRepository $assumptions,
        private readonly AcquisitionCapacityEngine $engine,
    ) {}

    public function projectFor(string $entityId, DateTimeImmutable $month): AcquisitionCapacity
    {
        $available = $this->assumptions->get(AssumptionKey::AvailableCash, $entityId, $month);
        $reserve = $this->assumptions->get(AssumptionKey::MaintenanceReserve, $entityId, $month);
        $required = $this->assumptions->get(AssumptionKey::DepositPercent, $entityId, $month);
        $monthly = $this->assumptions->get(AssumptionKey::MonthlyAccumulation, $entityId, $month);

        return $this->engine->project(
            $available->value,
            $reserve->value,
            $required->value,
            $monthly->value,
            [$available->id, $reserve->id, $required->id, $monthly->id],
        );
    }

    public function tryProjectFor(string $entityId, DateTimeImmutable $month): ?AcquisitionCapacity
    {
        try {
            return $this->projectFor($entityId, $month);
        } catch (MissingAssumptionException) {
            return null;
        }
    }
}
