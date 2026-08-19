<?php

namespace App\Domain\TaxRules;

use RuntimeException;

/**
 * Raised when more than one resolvable row matches a query. Picking an
 * arbitrary row would be a wrong number with an audit trail pointing at the
 * wrong version (K §4.2 rule 4, RF-018).
 */
final class AmbiguousRuleResolutionException extends RuntimeException
{
    public static function forTaxYear(string $ruleId, string $taxYear, int $count): self
    {
        return new self(
            "Ambiguous SARS rule '{$ruleId}' for tax year {$taxYear}: {$count} resolvable rows."
        );
    }

    public static function forDate(string $ruleId, string $date, int $count): self
    {
        return new self(
            "Ambiguous SARS rule '{$ruleId}' on {$date}: {$count} resolvable rows."
        );
    }
}
