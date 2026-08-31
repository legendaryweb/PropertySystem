<?php

namespace App\Http\Resources;

use App\Models\AcquisitionCost;
use App\Models\Property;
use App\Models\PropertyImprovement;
use App\Models\Valuation;
use App\Support\Dates;
use App\Support\MoneyFormat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Property */
class PropertyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $purchase = $this->purchases->first();
        $valuation = $this->valuations->sortByDesc('valued_on')->first();
        $bond = $this->bonds->first();
        $costs = $purchase?->relationLoaded('costs') ? $purchase->costs : collect();

        return [
            'id' => $this->id,
            'ownership_entity_id' => $this->ownership_entity_id,
            'property_uid' => $this->property_uid,
            'label' => $this->label,
            'erf_number' => $this->erf_number,
            'scheme_name' => $this->scheme_name,
            'scheme_number' => $this->scheme_number,
            'unit_number' => $this->unit_number,
            'title_deed_number' => $this->title_deed_number,
            'ownership_share_bps' => $this->ownership_share_bps,
            'purchase_id' => $purchase?->id,
            'purchase_price' => MoneyFormat::decimal($purchase?->purchase_price_cents),
            'currency' => 'ZAR',
            'valuation' => $valuation instanceof Valuation ? MoneyFormat::decimal((int) $valuation->amount_cents) : null,
            'valuation_basis' => $valuation?->basis,
            'bond_bank' => $bond?->bank,
            'acquisition_costs' => $costs->map(fn (AcquisitionCost $row) => [
                'id' => $row->id,
                'kind' => $row->kind,
                'amount' => MoneyFormat::decimal($row->amount_cents),
                'currency' => 'ZAR',
            ])->values()->all(),
            'valuations' => $this->valuations->map(fn (Valuation $row) => [
                'id' => $row->id,
                'amount' => MoneyFormat::decimal($row->amount_cents),
                'basis' => $row->basis,
                'valued_on' => Dates::iso($row->valued_on),
                'currency' => 'ZAR',
            ])->values()->all(),
            'improvements' => $this->whenLoaded('improvements', fn () => $this->improvements->map(fn (PropertyImprovement $row) => [
                'id' => $row->id,
                'kind' => $row->kind,
                'capital_cost' => MoneyFormat::decimal($row->capital_cost_cents),
                'monthly_income' => MoneyFormat::decimal($row->monthly_income_cents),
                'monthly_expense' => MoneyFormat::decimal($row->monthly_expense_cents),
                'commissioned_on' => Dates::iso($row->commissioned_on),
                'currency' => 'ZAR',
            ])->values()->all()),
            'checksum' => $this->materialChecksum(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
