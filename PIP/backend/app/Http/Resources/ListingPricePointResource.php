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
            'recorded_at' => $this->recorded_at->toISOString(),
            'source' => $this->source,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at->toISOString(),
        ];
    }
}
