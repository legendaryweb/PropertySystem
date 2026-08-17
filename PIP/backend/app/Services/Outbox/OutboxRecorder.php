<?php

namespace App\Services\Outbox;

use App\Models\OutboxEvent;

/**
 * Writes append-only outbox rows (deliverable D §10.1).
 *
 * `record()` is called from within an Eloquent `created` / `updated` / `deleted`
 * event, which fires synchronously on the same database connection as the domain
 * change. When the caller wraps the mutation in a `DB::transaction()`, the event
 * joins that transaction, so the domain change and its outbox row commit (or
 * roll back) together and an event can neither be lost nor invented.
 */
class OutboxRecorder
{
    public function record(
        string $entity,
        int $entityId,
        ?string $entityUid,
        string $change,
        ?string $checksum,
    ): OutboxEvent {
        return OutboxEvent::query()->create([
            'entity' => $entity,
            'entity_id' => $entityId,
            'entity_uid' => $entityUid,
            'change' => $change,
            'checksum' => $checksum,
            'occurred_at' => now(),
        ]);
    }
}
