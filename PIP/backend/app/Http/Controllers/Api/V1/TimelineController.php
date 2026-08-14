<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\AppendTimelineEventAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Timeline\StoreTimelineEventRequest;
use App\Http\Resources\TimelineEventResource;
use App\Services\Knowledge\TimelineService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TimelineController extends Controller
{
    public function __construct(
        private TimelineService $timelineService,
        private AppendTimelineEventAction $appendTimelineEventAction,
    ) {}

    public function index(Request $request, string $entityType, int $entityId): AnonymousResourceCollection
    {
        $query = $this->timelineService->forEntity($entityType, $entityId);

        return TimelineEventResource::collection($this->paginateOrAll($query, $request));
    }

    public function store(StoreTimelineEventRequest $request): TimelineEventResource
    {
        $event = $this->appendTimelineEventAction->execute(
            entityType: $request->string('entity_type')->toString(),
            entityId: $request->integer('entity_id'),
            eventType: $request->string('event_type')->toString(),
            payload: $request->input('payload', []),
            createdBy: $request->user()->id,
            occurredAt: $request->input('occurred_at'),
        );

        return new TimelineEventResource($event);
    }
}
