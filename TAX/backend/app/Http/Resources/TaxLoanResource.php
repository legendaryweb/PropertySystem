<?php

namespace App\Http\Resources;

use App\Models\TaxLoan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TaxLoan */
class TaxLoanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lender_entity_id' => $this->lender_entity_id,
            'borrower_entity_id' => $this->borrower_entity_id,
            'principal' => $this->principal,
            'rate_bps' => $this->rate_bps,
            'accrual_frequency' => $this->accrual_frequency,
            'payment_frequency' => $this->payment_frequency,
            'interest_paid_cents' => $this->interest_paid_cents,
            'interest_unpaid_cents' => $this->interest_unpaid_cents,
            'capitalises_interest' => $this->capitalises_interest,
            'start_date' => $this->start_date?->toDateString(),
            'maturity' => $this->maturity?->toDateString(),
            'notes' => $this->notes,
            'lender' => new TaxEntityResource($this->whenLoaded('lender')),
            'borrower' => new TaxEntityResource($this->whenLoaded('borrower')),
            'movements' => TaxLoanMovementResource::collection($this->whenLoaded('movements')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
