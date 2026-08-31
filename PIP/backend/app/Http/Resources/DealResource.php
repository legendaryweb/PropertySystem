<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DealResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $metadata = is_array($this->metadata) ? $this->metadata : [];

        return [
            'id' => $this->id,
            'property_id' => $this->property_id,
            'stage' => $this->stage?->value,
            'investment_score' => $this->investment_score,
            'risk_score' => $this->risk_score,
            'composite_rank' => $this->composite_rank,
            'notified' => $this->notified,
            'notified_at' => $this->notified_at,
            'dismissed_at' => $this->dismissed_at,
            'metadata' => $this->metadata,
            'score_assumptions' => $metadata['score_assumptions'] ?? null,
            'checksum' => $this->referenceChecksum(),
            'property' => new PropertyResource($this->whenLoaded('property')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
