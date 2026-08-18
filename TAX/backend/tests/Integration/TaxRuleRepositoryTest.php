<?php

namespace Tests\Integration;

use App\Domain\TaxRules\TaxRuleNotFoundException;
use App\Domain\TaxRules\TaxRuleRepository;
use App\Models\SarsTaxRule;
use Carbon\CarbonImmutable;
use Database\Seeders\SarsTaxRuleSeeder;
use Illuminate\Database\QueryException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\IntegrationTestCase;

/**
 * The real `TaxRuleRepository` against the seeded `_testing` database
 * (K §4.3). Asserts exact values — never recomputed in the test.
 */
final class TaxRuleRepositoryTest extends IntegrationTestCase
{
    private TaxRuleRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SarsTaxRuleSeeder::class);
        $this->repository = $this->app->make(TaxRuleRepository::class);
    }

    #[Test]
    public function resolves_a_year_scoped_rule_with_its_row_id(): void
    {
        $rule = $this->repository->get('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', '2026/27');

        $this->assertSame('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', $rule->ruleId);
        $this->assertSame('ZAR', $rule->unit);
        $this->assertSame(15_000_000, $rule->zarCents());
        $this->assertSame('2026/27', $rule->taxYear);
        $this->assertNotSame('', $rule->rowId);
    }

    #[Test]
    public function year_scoped_values_track_the_versioned_history(): void
    {
        $this->assertSame(
            10_000_000,
            $this->repository->get('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', '2025/26')->zarCents(),
        );
        $this->assertSame(
            15_000_000,
            $this->repository->get('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', '2026/27')->zarCents(),
        );
    }

    #[Test]
    public function resolves_the_official_rate_across_period_boundaries(): void
    {
        $this->assertSame(900, $this->rateOn('2024-10-15')); // 9.00%
        $this->assertSame(775, $this->rateOn('2026-01-15')); // 7.75%
        $this->assertSame(800, $this->rateOn('2026-08-15')); // 8.00%
    }

    #[Test]
    public function resolves_the_official_interest_rate_by_currency(): void
    {
        $rule = $this->repository->getOfficialInterestRate('ZAR', CarbonImmutable::parse('2026-03-01'));

        $this->assertSame('SECTION_7C_OFFICIAL_RATE', $rule->ruleId);
        $this->assertSame(775, $rule->basisPoints());
    }

    #[Test]
    public function rejects_non_zar_official_rate_requests(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->repository->getOfficialInterestRate('USD', CarbonImmutable::parse('2026-03-01'));
    }

    #[Test]
    public function returns_the_versioned_bracket_table_as_a_unit(): void
    {
        $rule = $this->repository->get('PERSONAL_INCOME_TAX_BRACKETS', '2026/27');

        $this->assertSame('bracket_table', $rule->unit);

        $table = $rule->bracketTable();
        $this->assertCount(7, $table);
        $this->assertSame(0, $table[0]['base_amount']);
        $this->assertSame(45, $table[6]['rate']);
        $this->assertSame(666339, $table[6]['base_amount']);
    }

    #[Test]
    public function returns_age_banded_rules_as_structured_json(): void
    {
        $rule = $this->repository->get('PERSONAL_INTEREST_EXEMPTION', '2026/27');

        $this->assertSame(
            ['under_65' => '23800.00', '65_and_over' => '34500.00'],
            $rule->json(),
        );
    }

    #[Test]
    public function throws_when_no_rule_resolves_for_a_tax_year(): void
    {
        $this->expectException(TaxRuleNotFoundException::class);

        // The official rate is date-scoped; it has no year-scoped row.
        $this->repository->get('SECTION_7C_OFFICIAL_RATE', '2026/27');
    }

    #[Test]
    public function throws_when_no_rule_resolves_on_a_date(): void
    {
        $this->expectException(TaxRuleNotFoundException::class);

        $this->repository->getOn('SECTION_7C_OFFICIAL_RATE', CarbonImmutable::parse('2020-01-01'));
    }

    #[Test]
    public function the_schema_rejects_overlapping_active_rows(): void
    {
        // K §4.2 rule 4. Two ACTIVE rows with the same rule_id whose effective
        // ranges overlap are a data error the EXCLUDE constraint must reject.
        $base = [
            'rule_id' => 'OVERLAP_PROBE',
            'tax_type' => 'personal',
            'rule_name' => 'Overlap probe',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-12-31',
            'value' => '1.00',
            'unit' => 'percent',
            'status' => 'ACTIVE',
        ];

        SarsTaxRule::create($base);

        $this->expectException(QueryException::class);

        SarsTaxRule::create(array_merge($base, ['effective_from' => '2026-06-01']));
    }

    private function rateOn(string $date): int
    {
        return $this->repository
            ->getOn('SECTION_7C_OFFICIAL_RATE', CarbonImmutable::parse($date))
            ->basisPoints();
    }
}
