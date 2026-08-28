<?php

namespace App\Http\Resources;

use App\Models\Bond;
use App\Models\BondRateChange;
use App\Models\BondReconciliationItem;
use App\Support\Dates;
use App\Support\MoneyFormat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Bond */
class BondResource extends JsonResource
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
            'bank' => $this->bank,
            'account_number' => $this->account_number,
            'original_principal' => MoneyFormat::decimal($this->original_principal_cents),
            'original_principal_cents' => $this->original_principal_cents,
            'scheduled_repayment' => MoneyFormat::decimal($this->scheduled_repayment_cents),
            'scheduled_repayment_cents' => $this->scheduled_repayment_cents,
            'currency' => 'ZAR',
            'original_term_months' => $this->original_term_months,
            'payment_day' => $this->payment_day,
            'first_payment_on' => Dates::iso($this->first_payment_on),
            'rate_type' => $this->rate_type,
            'rate_changes' => $this->whenLoaded('rateChanges', fn () => $this->rateChanges->map(fn (BondRateChange $row) => [
                'id' => $row->id,
                'effective_on' => Dates::iso($row->effective_on),
                'rate_bps' => $row->rate_bps,
            ])->values()->all()),
            'reconciliation_items' => $this->whenLoaded('reconciliationItems', fn () => $this->reconciliationItems->map(fn (BondReconciliationItem $row) => [
                'id' => $row->id,
                'schedule_closing' => MoneyFormat::decimal($row->schedule_closing_cents),
                'statement_closing' => MoneyFormat::decimal($row->statement_closing_cents),
                'difference' => MoneyFormat::decimal($row->difference_cents),
                'message' => $row->message,
                'currency' => 'ZAR',
            ])->values()->all()),
        ];
    }
}
