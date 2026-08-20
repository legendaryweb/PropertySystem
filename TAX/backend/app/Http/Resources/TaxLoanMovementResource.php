<?php

namespace App\Http\Resources;

use App\Models\TaxLoanMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TaxLoanMovement */
class TaxLoanMovementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type?->value,
            'amount_cents' => $this->amount_cents,
            'occurred_on' => $this->occurred_on?->toDateString(),
            'note' => $this->note,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
