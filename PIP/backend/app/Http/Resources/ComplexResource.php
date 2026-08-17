<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ComplexResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'construction_year' => $this->construction_year, 'unit_count' => $this->unit_count, 'metadata' => $this->metadata, 'suburb' => new SuburbResource($this->whenLoaded('suburb')), 'created_at' => $this->created_at, 'updated_at' => $this->updated_at];
    }
}
