<?php

namespace App\Services\Knowledge;

use App\Domain\Knowledge\ObservationType;
use App\Domain\Knowledge\TimelineEventType;
use App\Models\Observation;

class ObservationService
{
    public function __construct(
        private TimelineService $timelineService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int $userId, array $data): Observation
    {
        $observation = Observation::query()->create([
            'user_id' => $userId,
            'type' => $data['type'] instanceof ObservationType
                ? $data['type']
                : ObservationType::from($data['type']),
            'content' => $data['content'],
            'entity_type' => $data['entity_type'],
            'entity_id' => $data['entity_id'],
            'observed_at' => $data['observed_at'] ?? now(),
        ]);

        $this->timelineService->append(
            entityType: $data['entity_type'],
            entityId: $data['entity_id'],
            eventType: TimelineEventType::ObservationRecorded,
            payload: ['observation_id' => $observation->id, 'type' => $observation->type->value],
            createdBy: $userId,
            occurredAt: $observation->observed_at,
        );

        return $observation;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Observation $observation, array $data): Observation
    {
        $observation->update(collect($data)->only([
            'type',
            'content',
            'entity_type',
            'entity_id',
            'observed_at',
        ])->toArray());

        return $observation->fresh();
    }
}
