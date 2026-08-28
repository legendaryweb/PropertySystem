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
            'identity_number' => $this->identity_number,
            'tax_residency' => $this->tax_residency,
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'has_disability' => (bool) $this->has_disability,
            'medical_scheme_member_months' => (int) $this->medical_scheme_member_months,
            'medical_scheme_dependants' => (int) $this->medical_scheme_dependants,
            'marital_status' => $this->marital_status,
            'marriage_type' => $this->marriage_type,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
