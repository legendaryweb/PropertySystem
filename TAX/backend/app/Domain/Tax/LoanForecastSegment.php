<?php

namespace App\Domain\Tax;

use DateTimeImmutable;

/**
 * One segment of constant balance produced by the forecast (K §6.4). The unit
 * of work the section 7C engine sums over: a period during which the
 * outstanding principal and the contractual rate are both constant.
 *
 * The interval is half-open `[from, to)`. `interestCents` is the simple
 * interest accrued over the segment.
 */
final class LoanForecastSegment
{
    public function __construct(
        public readonly DateTimeImmutable $from,
        public readonly DateTimeImmutable $to,
        public readonly int $balanceCents,
        public readonly int $interestCents,
    ) {}
}
