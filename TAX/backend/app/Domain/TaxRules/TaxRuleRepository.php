<?php

namespace App\Domain\TaxRules;

use DateTimeInterface;

/**
 * The only way application code reads a SARS value (K §4.3). Implementations
 * live outside this namespace so the domain layer stays free of persistence
 * (M §2.1, M §10).
 *
 * Every method returns the value **and the row id that produced it**. A miss
 * throws; a silent default is a wrong number presented confidently.
 */
interface TaxRuleRepository
{
    /**
     * Resolve a year-scoped rule (e.g. donations exemption for "2026/27").
     */
    public function get(string $ruleId, string $taxYear): RuleResolution;

    /**
     * Resolve the row whose effective range covers `$date` (K §4.2 rule 3 —
     * by date, never "latest").
     */
    public function getOn(string $ruleId, DateTimeInterface $date): RuleResolution;

    /**
     * Official rate of interest in effect on `$date`. First cut: ZAR only
     * (K-Q8 deferred to 6.4).
     */
    public function getOfficialInterestRate(string $currency, DateTimeInterface $date): RuleResolution;

    /**
     * Personal income-tax bracket table for `$taxYear`, verifying that
     * `$taxableIncomeCents` falls in a published band (K §4.3, §9.3).
     */
    public function getPersonalIncomeTaxBracket(string $taxYear, int $taxableIncomeCents): RuleResolution;

    /**
     * Annual interest exemption for a natural person in `$taxYear`, resolved
     * for `$ageBand` (`under_65` | `65_and_over`). Returns a ZAR scalar that
     * still carries the source row id (K §4.3 age-banded scalars, §9.4).
     */
    public function getPersonalInterestExemption(string $taxYear, string $ageBand): RuleResolution;
}
