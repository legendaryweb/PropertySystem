<?php

namespace App\Domain\Tax;

/**
 * One scenario's thirteen-figure output (K §10). All monetary fields are
 * integer ZAR cents.
 *
 * Sign conventions (documented so the dashboard renders them consistently):
 *  - `potentialCompanyTaxEffectCents` is a *saving* (positive reduces tax).
 *  - `netCompanyCashImpactCents` = tax saving − interest paid (negative cash
 *    out to the company, since interest exceeds the tax saving).
 *  - `netPersonalCashImpactCents` = interest received − personal tax (positive
 *    cash in to the lender).
 *  - `netEstimatedTaxImpactCents` = personal tax + donations tax − company tax
 *    saving (positive = net tax cost, negative = net tax saved).
 *
 * A scenario is a what-if projection, so `label` is PROJECTED unless the
 * connected-person status is unknown, in which case it is REQUIRES REVIEW
 * (K §6.3, §18).
 */
final class ScenarioResult
{
    /**
     * The assumptions every scenario figure is built on, surfaced alongside
     * PROJECTED values (K §18).
     */
    public const ASSUMPTIONS = 'Constant outstanding balance over the analysis window; simple daily interest on a 365-day year; SARS values resolved at the analysis date.';

    public function __construct(
        public readonly string $scenario,
        public readonly int $rateBps,
        public readonly int $annualContractualInterestCents,
        public readonly int $companyInterestExpenseCents,
        public readonly int $potentialCompanyTaxEffectCents,
        public readonly int $personalInterestIncomeCents,
        public readonly int $personalInterestExemptionUsedCents,
        public readonly int $additionalTaxablePersonalIncomeCents,
        public readonly int $estimatedPersonalIncomeTaxEffectCents,
        public readonly int $section7cDeemedDonationCents,
        public readonly int $donationsExemptionUsedCents,
        public readonly int $potentialDonationsTaxCents,
        public readonly int $netCompanyCashImpactCents,
        public readonly int $netPersonalCashImpactCents,
        public readonly int $netEstimatedTaxImpactCents,
        public readonly ValueLabel $label,
    ) {}
}
