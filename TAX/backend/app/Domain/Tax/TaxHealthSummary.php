<?php

namespace App\Domain\Tax;

/**
 * A profile's tax-health summary for one tax year (K §17). The figures are
 * labelled (K §18) and the warnings are hedged (K §13.6). `asOf` is the date
 * the SARS rules and the loan balances were resolved against.
 */
final class TaxHealthSummary
{
    /**
     * @param  list<LabelledFigure>  $figures
     * @param  list<TaxWarning>  $warnings
     */
    public function __construct(
        public readonly string $profileType,
        public readonly string $taxYear,
        public readonly string $asOf,
        public readonly array $figures,
        public readonly array $warnings,
    ) {}
}
