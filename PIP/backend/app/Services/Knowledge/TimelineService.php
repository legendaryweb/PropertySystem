<?php

namespace App\Services\Knowledge;

use App\Domain\Knowledge\TimelineEventType;
use App\Models\TimelineEvent;

class TimelineService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function append(
        string $entityType,
        int $entityId,
        TimelineEventType $eventType,
        array $payload = [],
        ?int $createdBy = null,
        ?\DateTimeInterface $occurredAt = null,
    ): TimelineEvent {
        return TimelineEvent::query()->create([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'event_type' => $eventType,
            'payload' => $payload,
            'occurred_at' => $occurredAt ?? now(),
            'created_by' => $createdBy,
        ]);
    }

    public function forEntity(string $entityType, int $entityId)
    {
        return TimelineEvent::query()
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->orderByDesc('occurred_at')
            ->get();
    }
}
