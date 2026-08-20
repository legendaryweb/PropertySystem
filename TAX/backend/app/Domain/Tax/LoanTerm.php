<?php

namespace App\Domain\Tax;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * The inputs a loan forecast needs (K §11). Pure data — no persistence, no
 * clock. `principalCents` is the outstanding balance as at `startDate`;
 * movements strictly after `startDate` are applied as they occur.
 *
 * `capitalisesInterest` comes from the loan agreement, never from a system
 * default (K §11.2). When true, accrued-but-unpaid interest is added to
 * principal at each capitalisation boundary; when false it is tracked
 * separately and never compounds.
 */
final class LoanTerm
{
    /**
     * @param  list<LoanMovement>  $movements
     */
    public function __construct(
        public readonly int $principalCents,
        public readonly int $rateBps,
        public readonly DateTimeImmutable $startDate,
        public readonly DateTimeImmutable $endDate,
        public readonly array $movements = [],
        public readonly bool $capitalisesInterest = false,
        public readonly int $capitalisationIntervalMonths = 12,
    ) {
        if ($principalCents < 0) {
            throw new InvalidArgumentException('Loan principal cannot be negative.');
        }

        if ($rateBps < 0) {
            throw new InvalidArgumentException('Loan rate cannot be negative.');
        }

        if ($endDate <= $startDate) {
            throw new InvalidArgumentException('Loan end date must be after the start date.');
        }

        if ($capitalisationIntervalMonths < 1) {
            throw new InvalidArgumentException('Capitalisation interval must be at least one month.');
        }

        foreach ($movements as $movement) {
            if (! $movement instanceof LoanMovement) {
                throw new InvalidArgumentException('Movements must be LoanMovement instances.');
            }
        }
    }
}
