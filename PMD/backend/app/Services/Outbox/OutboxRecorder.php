<?php

namespace App\Services\Outbox;

use App\Models\OutboxEvent;

class OutboxRecorder
{
    public function record(
        string $entity,
        string $entityId,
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
