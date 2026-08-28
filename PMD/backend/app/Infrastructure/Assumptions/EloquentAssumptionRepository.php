<?php

namespace App\Infrastructure\Assumptions;

use App\Domain\Assumptions\AssumptionKey;
use App\Domain\Assumptions\AssumptionRepository;
use App\Domain\Assumptions\MissingAssumptionException;
use App\Domain\Assumptions\ResolvedAssumption;
use App\Models\Assumption;
use App\Support\Dates;
use DateTimeImmutable;

final class EloquentAssumptionRepository implements AssumptionRepository
{
    public function get(AssumptionKey $key, string $ownershipEntityId, DateTimeImmutable $asAt): ResolvedAssumption
    {
        $row = Assumption::query()
            ->where('ownership_entity_id', $ownershipEntityId)
            ->where('key', $key->value)
            ->whereDate('effective_from', '<=', $asAt->format('Y-m-d'))
            ->where(function ($query) use ($asAt): void {
                $query->whereNull('effective_until')
                    ->orWhereDate('effective_until', '>=', $asAt->format('Y-m-d'));
            })
            ->orderByDesc('effective_from')
            ->first();

        if ($row === null) {
            throw new MissingAssumptionException($key, $ownershipEntityId, $asAt);
        }

        return new ResolvedAssumption(
            $row->id,
            $key,
            (int) $row->value,
            Dates::immutable($row->effective_from),
        );
    }
}
