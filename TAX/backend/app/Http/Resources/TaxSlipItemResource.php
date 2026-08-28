<?php

namespace App\Http\Resources;

use App\Models\TaxSlipItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TaxSlipItem */
class TaxSlipItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sort_order' => $this->sort_order,
            'description' => $this->description,
            'quantity' => $this->quantity,
            'line_total_cents' => $this->line_total_cents,
            'catalogue_key' => $this->catalogue_key,
            'treatment' => $this->treatment->value,
            'taxable' => $this->taxable,
            'tax_line_code' => $this->tax_line_code,
        ];
    }
}
