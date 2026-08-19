<?php

namespace App\Domain\TaxRules;

use RuntimeException;

/**
 * Raised when no resolvable SARS rule exists for a given rule id and scope
 * (K §4.3). A silent default in a tax calculation is a wrong number presented
 * confidently, so resolution fails loudly instead.
 */
final class TaxRuleNotFoundException extends RuntimeException
{
    public static function forTaxYear(string $ruleId, string $taxYear): self
    {
        return new self("No resolvable SARS rule '{$ruleId}' for tax year {$taxYear}.");
    }

    public static function forDate(string $ruleId, string $date): self
    {
        return new self("No resolvable SARS rule '{$ruleId}' on {$date}.");
    }
}
