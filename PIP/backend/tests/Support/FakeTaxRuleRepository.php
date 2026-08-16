<?php

namespace Tests\Support;

use RuntimeException;

/**
 * Deterministic, offline stand-in for TAX's TaxRuleRepository (K §4.3).
 *
 * Reads the versioned SARS fixtures from tests/Fixtures/SarsRules/{tax_year}.json
 * so unit tests never touch live SARS data or a database. When TAX defines its
 * real repository contract in Phase 6.0, this class is the reference for the
 * fake used in its engine tests.
 */
final class FakeTaxRuleRepository
{
    /** @var array<string, array<string, array<string, mixed>>> [taxYear][ruleId] */
    private array $rules = [];

    public function __construct(string $fixturesDir)
    {
        $files = glob(rtrim($fixturesDir, '/').'/*.json');

        if ($files === false || $files === []) {
            throw new RuntimeException("No SARS rule fixtures found in {$fixturesDir}.");
        }

        foreach ($files as $file) {
            $data = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);

            foreach ($data['rows'] as $row) {
                $this->rules[$data['tax_year']][$row['rule_id']] = $row;
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $ruleId, string $taxYear): array
    {
        return $this->rules[$taxYear][$ruleId]
            ?? throw new RuntimeException("No SARS rule '{$ruleId}' for tax year {$taxYear}.");
    }
}
