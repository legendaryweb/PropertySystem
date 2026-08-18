<?php

namespace App\Domain\TaxRules;

use App\Models\SarsTaxRule;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * The SARS tax rules repository (K §4.3): the single, hard-coded-value-free way
 * to read a SARS rate, threshold or exemption. Resolution is explicit — a rule
 * id plus a tax year or a date — and throws `TaxRuleNotFoundException` rather
 * than returning a default.
 */
final class TaxRuleRepository
{
    /**
     * Resolve a year-scoped rule (e.g. "REBATE_PRIMARY", tax year "2026/27").
     */
    public function get(string $ruleId, string $taxYear): RuleResolution
    {
        $row = SarsTaxRule::query()
            ->where('rule_id', $ruleId)
            ->where('tax_year', $taxYear)
            ->where('status', RuleStatus::Active->value)
            ->first();

        if ($row === null) {
            throw TaxRuleNotFoundException::forTaxYear($ruleId, $taxYear);
        }

        return $this->resolve($row);
    }

    /**
     * Resolve a date-scoped rule, i.e. the ACTIVE row whose effective range
     * covers `$date` (K §4.3).
     */
    public function getOn(string $ruleId, CarbonInterface $date): RuleResolution
    {
        $dateString = $date->toDateString();

        $row = SarsTaxRule::query()
            ->where('rule_id', $ruleId)
            ->where('status', RuleStatus::Active->value)
            ->where('effective_from', '<=', $dateString)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $dateString))
            ->first();

        if ($row === null) {
            throw TaxRuleNotFoundException::forDate($ruleId, $dateString);
        }

        return $this->resolve($row);
    }

    /**
     * The official rate of interest (section 7C / 1(1) definition) in effect on
     * `$date`. Denominated in ZAR only (K §4.3).
     */
    public function getOfficialInterestRate(string $currency, CarbonInterface $date): RuleResolution
    {
        if (strtoupper($currency) !== 'ZAR') {
            throw new InvalidArgumentException('Only ZAR-denominated loans are supported.');
        }

        return $this->getOn('SECTION_7C_OFFICIAL_RATE', $date);
    }

    private function resolve(SarsTaxRule $row): RuleResolution
    {
        return new RuleResolution(
            ruleId: $row->rule_id,
            value: $row->value,
            unit: $row->unit,
            rowId: $row->id,
            taxYear: $row->tax_year,
            effectiveFrom: $row->effective_from->toDateString(),
            effectiveTo: $row->effective_to?->toDateString(),
            ruleName: $row->rule_name,
            sourceUrl: $row->source_url,
        );
    }
}
