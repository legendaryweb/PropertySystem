<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyResource extends JsonResource
{
    /**
     * `property_uid` stays withheld (deliverable E-Q2): it is the registry's
     * identity and PIP exposes the uid only via the reference envelope, never
     * as a bare resource field. `checksum` (E §4.1) is exposed so a consumer can
     * detect a material change without re-reading the whole entity.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'address' => $this->address,
            'erf_number' => $this->erf_number,
            'scheme_name' => $this->scheme_name,
            'scheme_number' => $this->scheme_number,
            'unit_number' => $this->unit_number,
            'title_deed_number' => $this->title_deed_number,
            'external_source' => $this->external_source,
            'external_id' => $this->external_id,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'bedrooms' => $this->bedrooms,
            'bathrooms' => $this->bathrooms,
            'listing_price' => $this->listing_price,
            'monthly_levies' => $this->monthly_levies,
            'monthly_rates' => $this->monthly_rates,
            'description' => $this->description,
            'metadata' => $this->metadata,
            'checksum' => $this->referenceChecksum(),
            'complex' => new ComplexResource($this->whenLoaded('complex')),
            'suburb' => new SuburbResource($this->whenLoaded('suburb')),
            'estate_agent' => new EstateAgentResource($this->whenLoaded('estateAgent')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
