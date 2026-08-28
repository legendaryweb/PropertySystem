<?php

namespace App\Domain\Bond;

enum BondMovementType: string
{
    case ScheduledRepayment = 'scheduled_repayment';
    case AdditionalRepayment = 'additional_repayment';
    case Advance = 'advance';
    case CapitalisedCost = 'capitalised_cost';
    case Fee = 'fee';
    case Penalty = 'penalty';

    public function changesPrincipal(): bool
    {
        return match ($this) {
            self::ScheduledRepayment, self::AdditionalRepayment, self::Advance, self::CapitalisedCost => true,
            self::Fee, self::Penalty => false,
        };
    }

    public function isUnexpectedFinancing(): bool
    {
        return match ($this) {
            self::Fee, self::Penalty, self::CapitalisedCost => true,
            self::ScheduledRepayment, self::AdditionalRepayment, self::Advance => false,
        };
    }
}
