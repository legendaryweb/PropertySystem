<?php

namespace App\Services;

use App\Models\TimelineEvent;

final class TimelineRecorder
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function record(
        string $ownershipEntityId,
        string $entity,
        string $entityId,
        string $event,
        array $payload = [],
    ): TimelineEvent {
        return TimelineEvent::query()->create([
            'ownership_entity_id' => $ownershipEntityId,
            'entity' => $entity,
            'entity_id' => $entityId,
            'event' => $event,
            'payload' => $this->serialisePayload($payload),
            'occurred_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function serialisePayload(array $payload): array
    {
        $out = [];
        foreach ($payload as $key => $value) {
            $out[$key] = $value instanceof \BackedEnum ? $value->value : $value;
        }

        return $out;
    }
}
