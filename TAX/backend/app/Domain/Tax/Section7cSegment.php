<?php

namespace App\Domain\Tax;

use DateTimeImmutable;

/**
 * One sub-segment of a section 7C calculation: a period over which both the
 * outstanding balance and the official rate are constant (K §6.4).
 *
 * The interval is half-open `[from, to)`. `officialRateBps` is the SARS
 * official rate in force, and `ruleRowId` the row that supplied it so a
 * rule-change can locate affected calculations (K §16.3).
 */
final class Section7cSegment
{
    public function __construct(
        public readonly DateTimeImmutable $from,
        public readonly DateTimeImmutable $to,
        public readonly int $balanceCents,
        public readonly int $officialRateBps,
        public readonly int $officialInterestCents,
        public readonly int $actualInterestCents,
        public readonly int $deemedDonationCents,
        public readonly string $ruleRowId,
    ) {}
}
