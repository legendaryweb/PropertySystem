<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SuburbResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'postal_code' => $this->postal_code, 'metadata' => $this->metadata, 'municipality' => new MunicipalityResource($this->whenLoaded('municipality')), 'created_at' => $this->created_at, 'updated_at' => $this->updated_at];
    }
}
