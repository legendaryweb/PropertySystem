<?php

namespace App\Actions;

use App\Domain\Knowledge\TimelineEventType;
use App\Models\TimelineEvent;
use App\Services\Knowledge\TimelineService;

class AppendTimelineEventAction
{
    public function __construct(
        private TimelineService $timelineService,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function execute(
        string $entityType,
        int $entityId,
        string $eventType,
        array $payload = [],
        ?int $createdBy = null,
        ?string $occurredAt = null,
    ): TimelineEvent {
        return $this->timelineService->append(
            entityType: $entityType,
            entityId: $entityId,
            eventType: TimelineEventType::from($eventType),
            payload: $payload,
            createdBy: $createdBy,
            occurredAt: $occurredAt ? new \DateTimeImmutable($occurredAt) : null,
        );
    }
}
