<?php

namespace App\Http\Resources;

use App\Models\TaxDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TaxDocument */
class TaxDocumentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tax_profile_id' => $this->tax_profile_id,
            'original_filename' => $this->original_filename,
            'mime' => $this->mime,
            'byte_size' => $this->byte_size,
            'checksum_sha256' => $this->checksum_sha256,
            'kind' => $this->kind->value,
            'supplier' => $this->supplier,
            'occurred_on' => $this->occurred_on?->toDateString(),
            'property_label' => $this->property_label,
            'review_status' => $this->review_status->value,
            'printed_total_cents' => $this->printed_total_cents,
            'calculated_total_cents' => $this->whenLoaded('slipItems', fn () => $this->calculatedTotalCents()),
            'gaps' => $this->gaps ?? [],
            'ocr_text' => $this->ocr_text,
            'items' => TaxSlipItemResource::collection($this->whenLoaded('slipItems')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'confirmed_at' => $this->confirmed_at,
        ];
    }
}
