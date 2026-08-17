<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ObservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'type' => $this->type?->value, 'content' => $this->content, 'entity_type' => $this->entity_type, 'entity_id' => $this->entity_id, 'observed_at' => $this->observed_at, 'created_at' => $this->created_at, 'updated_at' => $this->updated_at];
    }
}
