<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KnowledgeFactResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'entity_type' => $this->entity_type, 'entity_id' => $this->entity_id, 'fact_key' => $this->fact_key, 'fact_value' => $this->fact_value, 'confidence' => $this->confidence, 'verification_status' => $this->verification_status?->value, 'presentation_level' => $this->presentation_level, 'source_count' => $this->source_count, 'evidence_count' => $this->evidence_count, 'last_verified_at' => $this->last_verified_at, 'supersedes_id' => $this->supersedes_id, 'evidence' => EvidenceResource::collection($this->whenLoaded('evidence')), 'created_at' => $this->created_at, 'updated_at' => $this->updated_at];
    }
}
