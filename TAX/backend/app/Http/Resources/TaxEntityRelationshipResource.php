<?php

namespace App\Http\Resources;

use App\Models\TaxEntityRelationship;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TaxEntityRelationship */
class TaxEntityRelationshipResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'source_entity_id' => $this->source_entity_id,
            'target_entity_id' => $this->target_entity_id,
            'type' => $this->type,
            'share_count' => $this->share_count,
            'share_class' => $this->share_class,
            'target' => new TaxEntityResource($this->whenLoaded('target')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
