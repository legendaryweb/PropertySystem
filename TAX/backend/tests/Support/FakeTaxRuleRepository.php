<?php

namespace Tests\Support;

use App\Domain\TaxRules\RuleResolution;
use App\Domain\TaxRules\RuleStatus;
use App\Domain\TaxRules\TaxRuleNotFoundException;
use Carbon\CarbonInterface;
use InvalidArgumentException;
use RuntimeException;

/**
 * Deterministic, offline stand-in for TAX's `TaxRuleRepository` (K §4.3, M §12).
 *
 * Reads the versioned SARS fixtures from tests/Fixtures/SarsRules/{tax_year}.json,
 * which mirror the `sars_tax_rules` row shape, and resolves through the same
 * contract as production: `get(ruleId, taxYear)`, `getOn(ruleId, date)` and
 * `getOfficialInterestRate(currency, date)`, each returning a real
 * `RuleResolution` and throwing the production `TaxRuleNotFoundException` on a
 * miss. Bare PHP — no Laravel boot, no database — so unit tests stay M §2.1
 * compliant.
 *
 * This fake is only a stand-in for engine unit tests. It deliberately mirrors
 * resolution semantics so a unit test exercises the same decisions (ACTIVE
 * filter, date range, throw-on-miss) without the database; it does not replace
 * the integration suite that proves `TaxRuleRepository` against `_testing`.
 */
final class FakeTaxRuleRepository
{
    /**
     * @var list<array<string, mixed>>
     */
    private array $rows = [];

    public function __construct(string $fixturesDir)
    {
        $files = glob(rtrim($fixturesDir, '/').'/*.json');

        if ($files === false || $files === []) {
            throw new RuntimeException("No SARS rule fixtures found in {$fixturesDir}.");
        }

        foreach ($files as $file) {
            $data = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);

            foreach ($data['rows'] as $row) {
                $key = $row['rule_id'].'|'.$row['effective_from'].'|'.($row['effective_to'] ?? 'null');

                if (! isset($this->rows[$key])) {
                    $this->rows[$key] = $row;
                }
            }
        }
    }

    public function get(string $ruleId, string $taxYear): RuleResolution
    {
        foreach ($this->rows as $row) {
            if ($row['rule_id'] === $ruleId
                && $row['tax_year'] === $taxYear
                && $row['status'] === RuleStatus::Active->value) {
                return $this->resolve($row);
            }
        }

        throw TaxRuleNotFoundException::forTaxYear($ruleId, $taxYear);
    }

    public function getOn(string $ruleId, CarbonInterface $date): RuleResolution
    {
        $dateString = $date->toDateString();

        foreach ($this->rows as $row) {
            if ($row['rule_id'] !== $ruleId
                || $row['status'] !== RuleStatus::Active->value) {
                continue;
            }

            if ($row['effective_from'] <= $dateString
                && ($row['effective_to'] === null || $row['effective_to'] >= $dateString)) {
                return $this->resolve($row);
            }
        }

        throw TaxRuleNotFoundException::forDate($ruleId, $dateString);
    }

    public function getOfficialInterestRate(string $currency, CarbonInterface $date): RuleResolution
    {
        if (strtoupper($currency) !== 'ZAR') {
            throw new InvalidArgumentException('Only ZAR-denominated loans are supported.');
        }

        return $this->getOn('SECTION_7C_OFFICIAL_RATE', $date);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function resolve(array $row): RuleResolution
    {
        return new RuleResolution(
            ruleId: $row['rule_id'],
            value: $row['value'] !== null ? (string) $row['value'] : null,
            unit: $row['unit'],
            rowId: 'fake-'.substr(sha1($row['rule_id'].'|'.$row['effective_from'].'|'.($row['effective_to'] ?? 'null')), 0, 16),
            taxYear: $row['tax_year'],
            effectiveFrom: $row['effective_from'],
            effectiveTo: $row['effective_to'],
            ruleName: $row['rule_name'],
            sourceUrl: $row['source_url'] ?? null,
        );
    }
}
