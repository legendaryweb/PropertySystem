<?php

namespace App\Http\Resources;

use App\Models\TaxEntity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TaxEntity */
class TaxEntityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'name' => $this->name,
            'tax_reference_number' => $this->tax_reference_number,
            'tax_residency' => $this->tax_residency,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
