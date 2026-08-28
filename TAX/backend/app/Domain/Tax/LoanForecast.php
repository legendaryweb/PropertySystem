<?php

namespace App\Domain\Tax;

/**
 * The result of projecting a loan balance forward (K §11.3).
 *
 * `totalCapitalisedCents` is the interest that was added to principal — zero
 * for a non-capitalising loan, whose accrued interest is tracked separately
 * and never compounds (K §11.2).
 */
final class LoanForecast
{
    /**
     * @param  list<LoanForecastSegment>  $segments
     */
    public function __construct(
        public readonly array $segments,
        public readonly int $finalBalanceCents,
        public readonly int $totalInterestCents,
        public readonly int $totalCapitalisedCents,
    ) {}
}
