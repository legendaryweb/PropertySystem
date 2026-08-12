<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ListingPricePointResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'property_id' => $this->property_id,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'observed_at' => $this->observed_at->toISOString(),
            'previous_amount' => $this->previous_amount,
            'source' => $this->source,
            'evidence_id' => $this->evidence_id,
            'user_id' => $this->user_id,
            'created_at' => $this->created_at->toISOString(),
        ];
    }
}
