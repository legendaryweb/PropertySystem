<?php

namespace App\Domain\Tax;

/**
 * The outcome of a section 7C calculation (K §6.4).
 *
 * `deemedDonationCents` is OFFICIAL_RATE_INTEREST − ACTUAL_INTEREST floored at
 * zero and summed over the constant-balance/constant-rate segments. `label` is
 * CALCULATED for a conclusive run, or REQUIRES REVIEW when connected-person
 * status could not be established (K §6.3).
 */
final class Section7cResult
{
    /**
     * @param  list<Section7cSegment>  $segments
     * @param  list<string>  $ruleRowIds
     */
    public function __construct(
        public readonly int $officialInterestCents,
        public readonly int $actualInterestCents,
        public readonly int $deemedDonationCents,
        public readonly array $segments,
        public readonly array $ruleRowIds,
        public readonly ValueLabel $label,
        public readonly ?string $reviewReason = null,
    ) {}
}
