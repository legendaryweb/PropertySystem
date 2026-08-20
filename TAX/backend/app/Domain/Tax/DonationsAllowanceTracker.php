<?php

namespace App\Domain\Tax;

use App\Domain\TaxRules\RuleResolution;
use App\Domain\TaxRules\TaxRuleRepository;
use DateTimeImmutable;

/**
 * Per-natural-person, per-tax-year donations allowance (K §7.2).
 *
 * ```
 * AVAILABLE_EXEMPTION = ANNUAL_EXEMPTION − DONATIONS_ALREADY_USING_EXEMPTION
 * TAXABLE_DONATION    = MAX(0, NEW_DONATION − AVAILABLE_EXEMPTION)
 * ```
 *
 * Multiple loans and donations in one tax year consume one shared annual
 * exemption — the tracker is per person, not per loan (K §7.2). The exemption
 * is resolved per tax year from the repository, never hard-coded (K §7.1); the
 * donations tax rate is progressive and resolved by date.
 */
final class DonationsAllowanceTracker
{
    public function __construct(private readonly TaxRuleRepository $rules)
    {
    }

    public function assess(
        string $taxYear,
        DateTimeImmutable $asOf,
        int $newDonationCents,
        int $donationsAlreadyUsingExemptionCents = 0,
    ): DonationsAllowanceResult {
        $exemption = $this->rules->get('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', $taxYear);
        $annual = $exemption->zarCents();

        $available = max(0, $annual - $donationsAlreadyUsingExemptionCents);
        $taxable = max(0, $newDonationCents - $available);

        $rate = $this->rules->getOn('DONATIONS_TAX_RATE', $asOf);
        $tax = $this->progressiveTax($rate, $taxable);

        return new DonationsAllowanceResult(
            annualExemptionCents: $annual,
            exemptionAlreadyUsedCents: $donationsAlreadyUsingExemptionCents,
            availableExemptionCents: $available,
            taxableDonationCents: $taxable,
            donationsTaxCents: $tax,
            exemptionRuleRowId: $exemption->rowId,
            rateRuleRowId: $rate->rowId,
        );
    }

    /**
     * Progressive donations tax: base amount + marginal rate on the amount
     * above the band's floor (SARS whole-rand brackets).
     */
    private function progressiveTax(RuleResolution $rate, int $taxableCents): int
    {
        if ($taxableCents <= 0) {
            return 0;
        }

        $band = $rate->matchingBracket($taxableCents);
        $taxableRands = intdiv($taxableCents, 100);
        $overFloor = $taxableRands - $band['from'];

        $taxRands = $band['base_amount'] + intdiv($overFloor * $band['rate'], 100);

        return $taxRands * 100;
    }
}
