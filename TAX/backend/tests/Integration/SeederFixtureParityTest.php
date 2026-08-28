<?php

namespace Tests\Integration;

use App\Models\SarsTaxRule;
use App\Models\TaxYear;
use Database\Seeders\SarsTaxRuleSeeder;
use Database\Seeders\TaxYearSeeder;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\IntegrationTestCase;

/**
 * RF-023 — seeder ↔ catalogue parity. After seeding, every JSON catalogue
 * row is present in tax_testing with the same fields. Expected values come
 * from the catalogue file the seeder claims to load, not from a second
 * hand-copied fixture the seeder could drift from.
 */
final class SeederFixtureParityTest extends IntegrationTestCase
{
    #[Test]
    public function every_catalogue_row_lands_in_the_database_unchanged(): void
    {
        $cataloguePath = database_path('data/sars_tax_rules.json');
        $this->assertFileExists($cataloguePath);

        /** @var array{rows: list<array<string, mixed>>} $payload */
        $payload = json_decode((string) file_get_contents($cataloguePath), true, 512, JSON_THROW_ON_ERROR);
        $rows = $payload['rows'];
        $this->assertNotEmpty($rows, 'SARS catalogue has no rows.');

        $this->seed(SarsTaxRuleSeeder::class);

        $this->assertSame(
            count($rows),
            SarsTaxRule::query()->count(),
            'Seeder row count must equal catalogue JSON row count.',
        );

        foreach ($rows as $index => $row) {
            $stored = SarsTaxRule::query()
                ->where('rule_id', $row['rule_id'])
                ->where('effective_from', $row['effective_from'])
                ->first();

            $this->assertNotNull(
                $stored,
                "Catalogue row {$index} ({$row['rule_id']} @ {$row['effective_from']}) missing after seed.",
            );

            $this->assertSame($row['tax_type'], $stored->tax_type);
            $this->assertSame($row['rule_name'], $stored->rule_name);
            $this->assertSame($row['effective_to'], $stored->effective_to?->toDateString());
            $this->assertSame($row['tax_year'], $stored->tax_year);
            $this->assertSame($row['unit'], $stored->unit->value ?? $stored->unit);
            $this->assertSame($row['status'], $stored->status->value ?? $stored->status);

            $expectedValue = is_array($row['value'])
                ? json_encode($row['value'], JSON_THROW_ON_ERROR)
                : (string) $row['value'];
            $actualValue = is_array($stored->value)
                ? json_encode($stored->value, JSON_THROW_ON_ERROR)
                : (string) $stored->value;
            $this->assertSame($expectedValue, $actualValue, "value mismatch for {$row['rule_id']}");
        }
    }

    #[Test]
    public function seeder_is_insert_only_and_does_not_overwrite_existing_rows(): void
    {
        $this->seed(SarsTaxRuleSeeder::class);

        $rule = SarsTaxRule::query()
            ->where('rule_id', 'DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION')
            ->where('tax_year', '2026/27')
            ->firstOrFail();

        $originalValue = $rule->value;
        $catalogueCount = SarsTaxRule::query()->count();
        $rule->update(['notes' => 'operator annotation — must survive re-seed']);

        $this->seed(SarsTaxRuleSeeder::class);

        $again = $rule->fresh();
        $this->assertSame($originalValue, $again->value);
        $this->assertSame('operator annotation — must survive re-seed', $again->notes);
        $this->assertSame($catalogueCount, SarsTaxRule::query()->count());
    }

    #[Test]
    public function tax_year_seeder_matches_k_14_4_march_to_february_calendar(): void
    {
        $this->seed(TaxYearSeeder::class);

        // K §14.4: individual/trust years run 1 March → last day of February.
        // Labels and start years are the catalogue the seeder is specified to
        // ship (K §4.4 2024/25–2026/27); the end date is computed, not copied.
        foreach (['2024/25' => 2024, '2025/26' => 2025, '2026/27' => 2026] as $label => $startYear) {
            $year = TaxYear::query()->where('label', $label)->first();
            $this->assertNotNull($year, "Tax year {$label} missing after TaxYearSeeder.");

            $start = sprintf('%d-03-01', $startYear);
            $end = (new \DateTimeImmutable(sprintf('%d-03-01', $startYear)))
                ->modify('+1 year')
                ->modify('-1 day')
                ->format('Y-m-d');

            $this->assertSame($start, $year->start_date->toDateString(), "{$label} start");
            $this->assertSame($end, $year->end_date->toDateString(), "{$label} end (last day of February)");
        }

        $this->assertSame(3, TaxYear::query()->count());
    }
}
