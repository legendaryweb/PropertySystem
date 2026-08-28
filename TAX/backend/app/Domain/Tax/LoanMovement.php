<?php

namespace App\Domain\Tax;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * One dated advance or repayment on a loan (K §11.1). Immutable; amounts are
 * integer ZAR cents so the forecast never carries float drift (M §7.1).
 */
final class LoanMovement
{
    public function __construct(
        public readonly DateTimeImmutable $occurredOn,
        public readonly LoanMovementType $type,
        public readonly int $amountCents,
    ) {
        if ($amountCents < 0) {
            throw new InvalidArgumentException('A loan movement amount cannot be negative.');
        }
    }

    /**
     * Signed effect on the outstanding balance: positive for an advance,
     * negative for a repayment.
     */
    public function signedCents(): int
    {
        return $this->type === LoanMovementType::Advance
            ? $this->amountCents
            : -$this->amountCents;
    }
}
