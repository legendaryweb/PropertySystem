<?php

namespace App\Domain\Tax;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * The inputs to a loan optimisation analysis (K §10). The four scenarios
 * (A 0% / B contractual / C official / D user-defined) share every field
 * except the rate; scenario C's rate is resolved from the repository at
 * `asOf`.
 *
 * `from`/`to` are the inclusive analysis window (normally the tax year).
 * `connectedPerson` is null when the relationship cannot be established — the
 * engine then labels the comparison REQUIRES REVIEW rather than assuming
 * (K §6.3).
 */
final class ScenarioInput
{
    public function __construct(
        public readonly int $principalCents,
        public readonly int $contractualRateBps,
        public readonly int $userDefinedRateBps,
        public readonly DateTimeImmutable $from,
        public readonly DateTimeImmutable $to,
        public readonly DateTimeImmutable $asOf,
        public readonly string $taxYear,
        public readonly string $ageBand,
        public readonly int $employmentIncomeCents,
        public readonly int $otherTaxableIncomeCents,
        public readonly int $donationsAlreadyUsingExemptionCents,
        public readonly ?bool $connectedPerson,
        public readonly BorrowerType $borrowerType,
    ) {
        if ($principalCents < 0) {
            throw new InvalidArgumentException('Loan principal cannot be negative.');
        }

        if ($contractualRateBps < 0 || $userDefinedRateBps < 0) {
            throw new InvalidArgumentException('Scenario rates cannot be negative.');
        }

        if ($to <= $from) {
            throw new InvalidArgumentException('The analysis window must be non-empty.');
        }
    }
}
