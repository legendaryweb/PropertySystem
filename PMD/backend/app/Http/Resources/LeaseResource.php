<?php

namespace App\Http\Resources;

use App\Domain\Operations\LeaseRentSchedule;
use App\Models\Lease;
use App\Models\LeaseEscalation;
use App\Models\RentalInvoice;
use App\Models\RentalReceipt;
use App\Support\Dates;
use App\Support\MoneyFormat;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Lease */
class LeaseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $original = (int) $this->contractual_rent_cents;
        $escalations = $this->relationLoaded('escalations')
            ? $this->escalations
                ->map(fn (LeaseEscalation $row) => [Dates::immutable($row->effective_on), (int) $row->new_rent_cents])
                ->all()
            : [];
        $current = (new LeaseRentSchedule)->rentOn(
            $original,
            $escalations,
            new DateTimeImmutable('today'),
            (int) $this->escalation_bps,
            Dates::immutable($this->starts_on),
            $this->escalation_month !== null ? (int) $this->escalation_month : null,
        );

        return [
            'id' => $this->id,
            'ownership_entity_id' => $this->ownership_entity_id,
            'property_id' => $this->property_id,
            'tenant_id' => $this->tenant_id,
            'tenant' => $this->whenLoaded('tenant', fn () => [
                'id' => $this->tenant->id,
                'name' => $this->tenant->name,
            ]),
            'contractual_rent' => MoneyFormat::decimal($current),
            'contractual_rent_cents' => $current,
            'original_contractual_rent' => MoneyFormat::decimal($original),
            'currency' => 'ZAR',
            'escalation_bps' => $this->escalation_bps,
            'escalation_month' => $this->escalation_month,
            'starts_on' => Dates::iso($this->starts_on),
            'ends_on' => Dates::iso($this->ends_on),
            'deposit' => MoneyFormat::decimal($this->deposit_cents),
            'receipts' => $this->whenLoaded('receipts', fn () => $this->receipts->map(fn (RentalReceipt $row) => [
                'id' => $row->id,
                'received_on' => Dates::iso($row->received_on),
                'amount' => MoneyFormat::decimal($row->amount_cents),
                'currency' => 'ZAR',
                'status' => $row->status,
            ])->values()->all()),
            'invoices' => $this->whenLoaded('invoices', fn () => $this->invoices->map(fn (RentalInvoice $row) => [
                'id' => $row->id,
                'period_on' => Dates::iso($row->period_on),
                'amount' => MoneyFormat::decimal($row->amount_cents),
                'currency' => 'ZAR',
            ])->values()->all()),
            'escalations' => $this->whenLoaded('escalations', fn () => $this->escalations->map(fn (LeaseEscalation $row) => [
                'id' => $row->id,
                'effective_on' => Dates::iso($row->effective_on),
                'new_rent' => MoneyFormat::decimal($row->new_rent_cents),
                'currency' => 'ZAR',
            ])->values()->all()),
        ];
    }
}
