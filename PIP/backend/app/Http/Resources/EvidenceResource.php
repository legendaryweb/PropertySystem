<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EvidenceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'source' => $this->source, 'source_type' => $this->source_type?->value, 'document_id' => $this->document_id, 'url' => $this->url, 'captured_date' => $this->captured_date, 'verified_date' => $this->verified_date, 'confidence' => $this->confidence, 'verified' => $this->verified, 'checksum' => $this->checksum, 'entity_type' => $this->entity_type, 'entity_id' => $this->entity_id, 'created_at' => $this->created_at, 'updated_at' => $this->updated_at];
    }
}
