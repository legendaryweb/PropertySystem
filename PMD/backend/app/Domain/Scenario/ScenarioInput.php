<?php

namespace App\Domain\Scenario;

final readonly class ScenarioInput
{
    public function __construct(
        public int $contractualRentalCents,
        public int $otherIncomeCents,
        public int $vacancyCents,
        public int $unrecoverableArrearsCents,
        public int $operatingExpensesCents,
        public int $bondInterestCents,
        public int $bondCapitalCents,
        public int $additionalCapitalCents,
        public int $totalBondPaymentCents,
    ) {}

    public function apply(ScenarioModification $modification): self
    {
        $rental = $this->contractualRentalCents;
        $other = $this->otherIncomeCents;
        $vacancy = $this->vacancyCents;
        $opex = $this->operatingExpensesCents;
        $interest = $this->bondInterestCents;
        $capital = $this->bondCapitalCents;
        $additional = $this->additionalCapitalCents;
        $payment = $this->totalBondPaymentCents;

        match ($modification->field) {
            'contractual_rental' => $rental += $modification->deltaCents,
            'other_income' => $other += $modification->deltaCents,
            'vacancy' => $vacancy += $modification->deltaCents,
            'operating_expenses' => $opex += $modification->deltaCents,
            'bond_interest' => $interest += $modification->deltaCents,
            'bond_capital' => $capital += $modification->deltaCents,
            'additional_capital' => $additional += $modification->deltaCents,
            'total_bond_payment' => $payment += $modification->deltaCents,
            default => throw new \InvalidArgumentException("Unknown scenario field {$modification->field}."),
        };

        return new self($rental, $other, $vacancy, $this->unrecoverableArrearsCents, $opex, $interest, $capital, $additional, $payment);
    }
}
