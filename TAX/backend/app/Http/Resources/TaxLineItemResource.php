<?php

namespace App\Http\Resources;

use App\Models\TaxLineItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TaxLineItem */
class TaxLineItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tax_profile_id' => $this->tax_profile_id,
            'tax_document_id' => $this->tax_document_id,
            'code' => $this->code,
            'direction' => $this->direction->value,
            'amount_cents' => $this->amount_cents,
            'occurred_on' => $this->occurred_on->toDateString(),
            'supplier' => $this->supplier,
            'property_label' => $this->property_label,
            'status' => $this->status->value,
            'provenance' => $this->provenance->value,
            'source_system' => $this->source_system,
            'source_entity' => $this->source_entity,
            'source_id' => $this->source_id,
            'source_checksum' => $this->source_checksum,
            'review_reason' => $this->review_reason,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
