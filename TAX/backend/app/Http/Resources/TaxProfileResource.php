<?php

namespace App\Http\Resources;

use App\Models\TaxProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TaxProfile */
class TaxProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tax_entity_id' => $this->tax_entity_id,
            'tax_year_id' => $this->tax_year_id,
            // Effective period dates: per-company override, else the tax year's
            // real dates (K §14.4). Callers eager-load `taxYear`.
            'start_date' => $this->effectiveStartDate()?->toDateString(),
            'end_date' => $this->effectiveEndDate()?->toDateString(),
            'is_open' => $this->is_open,
            'entity' => new TaxEntityResource($this->whenLoaded('entity')),
            'tax_year' => new TaxYearResource($this->whenLoaded('taxYear')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
