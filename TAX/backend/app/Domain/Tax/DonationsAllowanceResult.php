<?php

namespace App\Domain\Tax;

/**
 * The donations-allowance position for a natural person in one tax year
 * (K §7.2). `availableExemptionCents` is the remaining headroom;
 * `taxableDonationCents` the portion of the new donation above it; and
 * `donationsTaxCents` the progressive tax on that taxable portion.
 */
final class DonationsAllowanceResult
{
    public function __construct(
        public readonly int $annualExemptionCents,
        public readonly int $exemptionAlreadyUsedCents,
        public readonly int $availableExemptionCents,
        public readonly int $taxableDonationCents,
        public readonly int $donationsTaxCents,
        public readonly string $exemptionRuleRowId,
        public readonly string $rateRuleRowId,
    ) {}
}
