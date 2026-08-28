<?php

namespace App\Domain\Tax;

/**
 * The personal interest-income position for a natural person in one tax year
 * (K §9.2). `taxableInterestCents` is the gross interest above the age-banded
 * exemption; `projectedTaxableIncomeCents` feeds the marginal-bracket
 * projection (K §9.3); `estimatedMarginalTaxCents` is the marginal rate applied
 * to the incremental taxable interest, never an average rate.
 */
final class InterestExposureResult
{
    public function __construct(
        public readonly int $grossInterestCents,
        public readonly int $exemptionCents,
        public readonly int $taxableInterestCents,
        public readonly int $projectedTaxableIncomeCents,
        public readonly int $marginalRatePercent,
        public readonly int $estimatedMarginalTaxCents,
        public readonly bool $movedIntoHigherBracket,
        public readonly string $exemptionRuleRowId,
        public readonly string $bracketRuleRowId,
        public readonly string $ageBand,
        public readonly ValueLabel $label,
    ) {}

    /**
     * The K §9.4 wording: the figure and age band are resolved from §4, and
     * the exemption is described as *current* and *may* be taxable — never a
     * prohibition and never a permanent number.
     */
    public function wording(): string
    {
        return sprintf(
            'Current SARS interest exemption is R%s for an individual %s. Interest above the applicable exemption may be taxable.',
            Money::formatted($this->exemptionCents),
            $this->ageBand === '65_and_over' ? '65 and over' : 'under 65',
        );
    }
}
