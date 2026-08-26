<?php

namespace App\Services;

use App\Domain\Reference\Checksum;
use App\Infrastructure\Tax\TaxIngestClient;
use App\Models\Expense;
use App\Models\OtherIncome;
use App\Models\OwnershipEntity;
use App\Models\Property;
use App\Models\PropertyImprovement;
use App\Models\RentalReceipt;
use App\Models\StoredAmortisationPeriod;
use App\Models\Valuation;
use App\Services\Outbox\OutboxRecorder;
use App\Support\Dates;

final class TaxPublisher
{
    public function __construct(
        private readonly TaxIngestClient $tax,
        private readonly OutboxRecorder $outbox,
    ) {}

    public function expense(Expense $expense, Property $property, OwnershipEntity $entity): void
    {
        $checksum = $expense->materialChecksum();
        $expense->forceFill(['checksum' => $checksum])->save();
        $this->outbox->record('expense', $expense->id, $property->property_uid, 'updated', $checksum);

        $this->push(
            $entity,
            'expense',
            $expense->id,
            ['category' => $expense->category->value, 'amount_cents' => $expense->amount_cents, 'occurred_on' => Dates::iso($expense->occurred_on)],
            $expense->category->value,
            (int) $expense->amount_cents,
            (string) Dates::iso($expense->occurred_on),
            $property->label,
        );
    }

    public function otherIncome(OtherIncome $income, Property $property, OwnershipEntity $entity): void
    {
        $checksum = $income->materialChecksum();
        $income->forceFill(['checksum' => $checksum])->save();
        $this->outbox->record('other_income', $income->id, $property->property_uid, 'updated', $checksum);

        $this->push(
            $entity,
            'other_income',
            $income->id,
            ['kind' => $income->kind->value, 'amount_cents' => $income->amount_cents, 'occurred_on' => Dates::iso($income->occurred_on)],
            $income->kind->value,
            (int) $income->amount_cents,
            (string) Dates::iso($income->occurred_on),
            $property->label,
        );
    }

    public function receipt(RentalReceipt $receipt, Property $property, OwnershipEntity $entity): void
    {
        $checksum = $receipt->materialChecksum();
        $receipt->forceFill(['checksum' => $checksum])->save();
        $this->outbox->record('rental_receipt', $receipt->id, $property->property_uid, 'updated', $checksum);

        $this->push(
            $entity,
            'rental_receipt',
            $receipt->id,
            ['amount_cents' => $receipt->amount_cents, 'received_on' => Dates::iso($receipt->received_on)],
            'rental',
            (int) $receipt->amount_cents,
            (string) Dates::iso($receipt->received_on),
            $property->label,
        );
    }

    public function valuation(Valuation $valuation, Property $property, OwnershipEntity $entity): void
    {
        $checksum = $valuation->materialChecksum();
        $this->outbox->record('valuation', $valuation->id, $property->property_uid, 'updated', $checksum);
        assert($entity->id !== '');
    }

    public function improvement(PropertyImprovement $improvement, Property $property, OwnershipEntity $entity): void
    {
        $checksum = $improvement->materialChecksum();
        $this->outbox->record('improvement', $improvement->id, $property->property_uid, 'updated', $checksum);

        $this->push(
            $entity,
            'improvement',
            $improvement->id,
            ['kind' => $improvement->kind, 'capital_cost_cents' => $improvement->capital_cost_cents, 'commissioned_on' => Dates::iso($improvement->commissioned_on)],
            (string) $improvement->kind,
            (int) $improvement->capital_cost_cents,
            (string) Dates::iso($improvement->commissioned_on),
            $property->label,
        );
    }

    public function bondInterest(StoredAmortisationPeriod $period, Property $property, OwnershipEntity $entity): void
    {
        $checksum = $this->periodChecksum($period, 'interest');
        $this->outbox->record('bond_interest', $period->id, $property->property_uid, 'updated', $checksum);

        $this->push(
            $entity,
            'bond_interest',
            $period->id,
            ['amount_cents' => $period->interest_cents, 'period_on' => Dates::iso($period->period_start)],
            'interest',
            (int) $period->interest_cents,
            (string) Dates::iso($period->period_start),
            $property->label,
        );
    }

    public function bondCapital(StoredAmortisationPeriod $period, Property $property, OwnershipEntity $entity): void
    {
        $checksum = $this->periodChecksum($period, 'capital');
        $this->outbox->record('bond_capital', $period->id, $property->property_uid, 'updated', $checksum);

        $this->push(
            $entity,
            'bond_capital',
            $period->id,
            ['amount_cents' => $period->capital_cents, 'period_on' => Dates::iso($period->period_start)],
            'capital',
            (int) $period->capital_cents,
            (string) Dates::iso($period->period_start),
            $property->label,
        );
    }

    /**
     * @param  array<string, mixed>  $material
     */
    private function push(
        OwnershipEntity $entity,
        string $kind,
        string $id,
        array $material,
        string $category,
        int $amountCents,
        string $occurredOn,
        ?string $propertyLabel,
    ): void {
        if ($entity->tax_profile_id === null) {
            return;
        }

        $this->tax->push($this->tax->envelope(
            $kind,
            $id,
            $material,
            $entity->tax_profile_id,
            $category,
            $amountCents,
            $occurredOn,
            $propertyLabel,
        ));
    }

    private function periodChecksum(StoredAmortisationPeriod $period, string $component): string
    {
        return Checksum::for([
            'component' => $component,
            'amount_cents' => $component === 'interest' ? $period->interest_cents : $period->capital_cents,
            'period_on' => Dates::iso($period->period_start),
        ]);
    }
}
