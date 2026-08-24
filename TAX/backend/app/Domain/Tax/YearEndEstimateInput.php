<?php

namespace App\Domain\Tax;

use DateTimeImmutable;

final class YearEndEstimateInput
{
    /**
     * @param  list<YearEndLine>  $lines
     */
    public function __construct(
        public readonly string $profileType,
        public readonly string $taxYear,
        public readonly DateTimeImmutable $asOf,
        public readonly TaxpayerFacts $facts,
        public readonly array $lines,
    ) {}
}
