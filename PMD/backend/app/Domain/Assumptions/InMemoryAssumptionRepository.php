<?php

namespace App\Domain\Assumptions;

use DateTimeImmutable;

/**
 * In-memory repository for unit tests. Production uses EloquentAssumptionRepository.
 */
final class InMemoryAssumptionRepository implements AssumptionRepository
{
    /** @var list<array{id: string, entity: string, key: AssumptionKey, value: int, from: DateTimeImmutable, until: ?DateTimeImmutable}> */
    private array $rows = [];

    public function put(
        string $id,
        string $ownershipEntityId,
        AssumptionKey $key,
        int $value,
        DateTimeImmutable $effectiveFrom,
        ?DateTimeImmutable $effectiveUntil = null,
    ): void {
        $this->rows[] = [
            'id' => $id,
            'entity' => $ownershipEntityId,
            'key' => $key,
            'value' => $value,
            'from' => $effectiveFrom,
            'until' => $effectiveUntil,
        ];
    }

    public function get(AssumptionKey $key, string $ownershipEntityId, DateTimeImmutable $asAt): ResolvedAssumption
    {
        $match = null;
        foreach ($this->rows as $row) {
            if ($row['entity'] !== $ownershipEntityId || $row['key'] !== $key) {
                continue;
            }
            if ($row['from'] > $asAt) {
                continue;
            }
            if ($row['until'] !== null && $row['until'] < $asAt) {
                continue;
            }
            if ($match === null || $row['from'] > $match['from']) {
                $match = $row;
            }
        }

        if ($match === null) {
            throw new MissingAssumptionException($key, $ownershipEntityId, $asAt);
        }

        return new ResolvedAssumption($match['id'], $match['key'], $match['value'], $match['from']);
    }
}
