<?php

namespace App\Http\Resources;

use App\Models\Expense;
use App\Support\Dates;
use App\Support\MoneyFormat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Expense */
class ExpenseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ownership_entity_id' => $this->ownership_entity_id,
            'property_id' => $this->property_id,
            'category' => $this->category,
            'amount' => MoneyFormat::decimal($this->amount_cents),
            'amount_cents' => $this->amount_cents,
            'currency' => 'ZAR',
            'occurred_on' => Dates::iso($this->occurred_on),
            'relates_to_on' => Dates::iso($this->relates_to_on),
            'status' => $this->status,
            'checksum' => $this->checksum,
            'note' => $this->note,
            'document_id' => $this->document_id,
        ];
    }
}
