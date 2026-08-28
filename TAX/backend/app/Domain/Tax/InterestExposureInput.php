<?php

namespace App\Domain\Tax;

/**
 * Inputs for a personal interest-income assessment (K §9.2). Monetary amounts
 * are integer ZAR cents; the age band is one of `under_65` | `65_and_over`.
 */
final class InterestExposureInput
{
    public function __construct(
        public readonly string $taxYear,
        public readonly string $ageBand,
        public readonly int $interestReceivedCents,
        public readonly int $interestAccruedCents,
        public readonly int $employmentIncomeCents,
        public readonly int $otherTaxableIncomeCents,
    ) {}
}
