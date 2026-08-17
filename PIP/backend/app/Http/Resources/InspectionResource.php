<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InspectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'property_id' => $this->property_id, 'type' => $this->type, 'findings' => $this->findings, 'inspected_at' => $this->inspected_at, 'metadata' => $this->metadata, 'property' => new PropertyResource($this->whenLoaded('property')), 'created_at' => $this->created_at, 'updated_at' => $this->updated_at];
    }
}
