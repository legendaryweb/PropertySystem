<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TimelineEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'entity_type' => $this->entity_type, 'entity_id' => $this->entity_id, 'event_type' => $this->event_type?->value, 'payload' => $this->payload, 'occurred_at' => $this->occurred_at, 'created_by' => $this->created_by, 'created_at' => $this->created_at];
    }
}
