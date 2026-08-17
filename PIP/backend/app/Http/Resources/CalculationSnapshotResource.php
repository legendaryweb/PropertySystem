<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CalculationSnapshotResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'engine' => $this->engine, 'engine_version' => $this->engine_version, 'entity_type' => $this->entity_type, 'entity_id' => $this->entity_id, 'inputs' => $this->inputs, 'outputs' => $this->outputs, 'calculated_at' => $this->calculated_at, 'created_at' => $this->created_at];
    }
}
