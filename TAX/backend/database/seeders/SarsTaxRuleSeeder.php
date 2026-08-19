<?php

namespace Database\Seeders;

use App\Domain\TaxRules\RuleStatus;
use App\Models\SarsTaxRule;
use Illuminate\Database\Seeder;
use JsonException;
use RuntimeException;

/**
 * Loads the versioned SARS catalogue (K §4.4) from
 * `database/data/sars_tax_rules.json`. Insert-only: existing
 * (rule_id, effective_from) rows are left untouched (K §4.2 never overwrite).
 *
 * The JSON is the source of truth so no SARS numeric literal lives in PHP.
 */
class SarsTaxRuleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->rows() as $row) {
            $exists = SarsTaxRule::query()
                ->where('rule_id', $row['rule_id'])
                ->where('effective_from', $row['effective_from'])
                ->exists();

            if ($exists) {
                continue;
            }

            if (is_array($row['value'])) {
                $row['value'] = json_encode($row['value'], JSON_THROW_ON_ERROR);
            }

            $row['status'] ??= RuleStatus::Active->value;

            SarsTaxRule::query()->create($row);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(): array
    {
        $path = database_path('data/sars_tax_rules.json');
        if (! is_file($path)) {
            throw new RuntimeException("SARS catalogue missing at {$path}.");
        }

        try {
            /** @var array{rows: list<array<string, mixed>>} $payload */
            $payload = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException("SARS catalogue is not valid JSON: {$e->getMessage()}", 0, $e);
        }

        if (! isset($payload['rows']) || ! is_array($payload['rows']) || $payload['rows'] === []) {
            throw new RuntimeException('SARS catalogue has no rows.');
        }

        return $payload['rows'];
    }
}
