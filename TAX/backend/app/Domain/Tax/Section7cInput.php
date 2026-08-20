<?php

namespace App\Domain\Tax;

use InvalidArgumentException;

/**
 * The inputs to a section 7C calculation (K §6.3, §6.4).
 *
 * `segments` are the constant-balance periods from the loan forecast.
 * `contractualRateBps` is the loan's actual (agreed) rate. `connectedPerson`
 * is `true` when the relationship is a connected person, `false` when it is
 * conclusively not, and `null` when it cannot be established — the engine
 * never assumes it (K §6.3). `excluded` marks a statutory exclusion.
 */
final class Section7cInput
{
    /**
     * @param  list<LoanForecastSegment>  $segments
     */
    public function __construct(
        public readonly array $segments,
        public readonly int $contractualRateBps,
        public readonly ?bool $connectedPerson,
        public readonly bool $excluded = false,
        public readonly ?string $exclusionReason = null,
    ) {
        if ($contractualRateBps < 0) {
            throw new InvalidArgumentException('Contractual rate cannot be negative.');
        }

        foreach ($segments as $segment) {
            if (! $segment instanceof LoanForecastSegment) {
                throw new InvalidArgumentException('Segments must be LoanForecastSegment instances.');
            }
        }
    }
}
