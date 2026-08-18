<?php

namespace Tests\Integration;

use App\Domain\TaxRules\RuleUnit;
use App\Domain\TaxRules\TaxRuleNotFoundException;
use App\Domain\TaxRules\TaxRuleRepository;
use App\Models\SarsTaxRule;
use Database\Seeders\SarsTaxRuleSeeder;
use DateTimeImmutable;
use Illuminate\Database\QueryException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\IntegrationTestCase;

/**
 * The real TaxRuleRepository against tax_testing (K §4.3). Expected money
 * values are cited from K / SARS, not read back from the seeder.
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

        $expectedId = SarsTaxRule::query()
            ->where('rule_id', 'DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION')
            ->where('tax_year', '2026/27')
            ->value('id');

        $this->assertSame('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', $rule->ruleId);
        $this->assertSame(RuleUnit::Zar->value, $rule->unit);
        $this->assertSame(15_000_000, $rule->zarCents()); // K §7.1
        $this->assertSame('2026/27', $rule->taxYear);
        $this->assertSame($expectedId, $rule->rowId);
    }

    #[Test]
    public function a_2024_25_resolution_is_unchanged_by_the_presence_of_2026_27_rows(): void
    {
        $this->assertSame(
            10_000_000,
            $this->repository->get('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', '2024/25')->zarCents(),
        );
        $this->assertSame(
            15_000_000,
            $this->repository->get('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', '2026/27')->zarCents(),
        );
    }

    #[Test]
    public function resolves_the_official_rate_on_inclusive_period_edges(): void
    {
        // Catalogue: 8.00% 2025-09-01..2025-11-30; 7.75% 2025-12-01..2026-05-31.
        $this->assertSame(800, $this->rateOn('2025-11-30'));
        $this->assertSame(775, $this->rateOn('2025-12-01'));
        $this->assertSame(775, $this->rateOn('2026-05-31'));
        $this->assertSame(800, $this->rateOn('2026-06-01'));
    }

    #[Test]
    public function resolves_the_official_interest_rate_by_currency(): void
    {
        $rule = $this->repository->getOfficialInterestRate('ZAR', new DateTimeImmutable('2026-03-01'));

        $this->assertSame('SECTION_7C_OFFICIAL_RATE', $rule->ruleId);
        $this->assertSame(775, $rule->basisPoints()); // K §6.5
    }

    #[Test]
    public function rejects_non_zar_official_rate_requests(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Official rate is ZAR-only; received 'USD'.");

        $this->repository->getOfficialInterestRate('USD', new DateTimeImmutable('2026-03-01'));
    }

    #[Test]
    public function returns_the_versioned_bracket_table_as_a_unit(): void
    {
        $rule = $this->repository->get('PERSONAL_INCOME_TAX_BRACKETS', '2026/27');

        $this->assertSame(RuleUnit::BracketTable->value, $rule->unit);

        $table = $rule->bracketTable();
        $this->assertCount(7, $table);
        $this->assertSame(0, $table[0]['base_amount']);
        $this->assertSame(18, $table[0]['rate']);
        $this->assertSame(245100, $table[0]['to']); // SARS 2026/27 first band, whole rands
        $this->assertSame(45, $table[6]['rate']);
        $this->assertSame(666339, $table[6]['base_amount']);
    }

    #[Test]
    public function returns_age_banded_and_per_member_shapes_on_their_own_units(): void
    {
        $interest = $this->repository->get('PERSONAL_INTEREST_EXEMPTION', '2026/27');
        $this->assertSame(RuleUnit::AgeBandTable->value, $interest->unit);
        $this->assertSame(
            ['under_65' => '23800.00', '65_and_over' => '34500.00'],
            $interest->ageBandTable(),
        );

        $medical = $this->repository->get('MEDICAL_TAX_CREDIT', '2026/27');
        $this->assertSame(RuleUnit::PerMemberTable->value, $medical->unit);
        $this->assertSame('376.00', $medical->perMemberTable()['main_member']);
    }

    #[Test]
    public function personal_income_tax_bracket_confirms_the_income_fits_a_band(): void
    {
        $rule = $this->repository->getPersonalIncomeTaxBracket('2026/27', 100_00);
        $band = $rule->matchingBracket(100_00);

        $this->assertSame(18, $band['rate']);
        $this->assertSame(0, $band['from']);
    }

    #[Test]
    public function pending_review_row_does_not_change_active_resolution(): void
    {
        SarsTaxRule::factory()->pendingReview()->create([
            'rule_id' => 'DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION',
            'effective_from' => '2026-03-01',
            'effective_to' => '2027-02-28',
            'tax_year' => '2026/27',
            'value' => '999999.00',
            'unit' => RuleUnit::Zar,
        ]);

        $this->assertSame(
            15_000_000,
            $this->repository->get('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', '2026/27')->zarCents(),
        );
    }

    #[Test]
    public function superseded_year_scoped_row_still_resolves_historically(): void
    {
        SarsTaxRule::factory()->superseded()->create([
            'rule_id' => 'DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION',
            'effective_from' => '2023-03-01',
            'effective_to' => '2024-02-29',
            'tax_year' => '2023/24',
            'value' => '100000.00',
            'unit' => RuleUnit::Zar,
        ]);

        $this->assertSame(
            10_000_000,
            $this->repository->get('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', '2023/24')->zarCents(),
        );
    }

    #[Test]
    public function an_overlapping_superseded_correction_does_not_beat_the_active_row(): void
    {
        SarsTaxRule::factory()->superseded()->create([
            'rule_id' => 'DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION',
            'effective_from' => '2026-03-01',
            'effective_to' => '2027-02-28',
            'tax_year' => '2026/27',
            'value' => '100000.00',
            'unit' => RuleUnit::Zar,
        ]);

        $this->assertSame(
            15_000_000,
            $this->repository->get('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', '2026/27')->zarCents(),
        );
    }

    #[Test]
    public function throws_when_no_rule_resolves_for_a_tax_year(): void
    {
        $this->expectException(TaxRuleNotFoundException::class);
        $this->expectExceptionMessage("No resolvable SARS rule 'SECTION_7C_OFFICIAL_RATE' for tax year 2026/27.");

        $this->repository->get('SECTION_7C_OFFICIAL_RATE', '2026/27');
    }

    #[Test]
    public function throws_when_no_rule_resolves_on_a_date(): void
    {
        $this->expectException(TaxRuleNotFoundException::class);
        $this->expectExceptionMessage("No resolvable SARS rule 'SECTION_7C_OFFICIAL_RATE' on 2020-01-01.");

        $this->repository->getOn('SECTION_7C_OFFICIAL_RATE', new DateTimeImmutable('2020-01-01'));
    }

    #[Test]
    public function the_schema_rejects_overlapping_active_rows(): void
    {
        $base = [
            'rule_id' => 'OVERLAP_PROBE',
            'tax_type' => 'personal',
            'rule_name' => 'Overlap probe',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-12-31',
            'value' => '1.00',
            'unit' => RuleUnit::Percent,
            'status' => 'ACTIVE',
        ];

        SarsTaxRule::query()->create($base);

        $this->expectException(QueryException::class);

        SarsTaxRule::query()->create(array_merge($base, ['effective_from' => '2026-06-01']));
    }

    #[Test]
    public function pending_review_may_overlap_an_active_row(): void
    {
        $active = SarsTaxRule::query()->create([
            'rule_id' => 'PROPOSAL_PROBE',
            'tax_type' => 'personal',
            'rule_name' => 'Proposal probe',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-12-31',
            'value' => '1.00',
            'unit' => RuleUnit::Percent,
            'status' => 'ACTIVE',
        ]);

        $proposal = SarsTaxRule::factory()->pendingReview()->create([
            'rule_id' => 'PROPOSAL_PROBE',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-12-31',
            'value' => '2.00',
            'unit' => RuleUnit::Percent,
            'supersedes_rule_id' => $active->id,
        ]);

        $this->assertSame($active->id, $proposal->supersedes_rule_id);
        $this->assertTrue(
            SarsTaxRule::query()->where('id', $proposal->id)->where('status', 'PENDING_REVIEW')->exists(),
        );
    }

    #[Test]
    public function self_referential_fk_accepts_a_real_predecessor_row(): void
    {
        $predecessor = SarsTaxRule::factory()->create([
            'rule_id' => 'FK_PROBE',
            'effective_from' => '2024-03-01',
            'effective_to' => '2025-02-28',
            'tax_year' => '2024/25',
        ]);

        $successor = SarsTaxRule::factory()->create([
            'rule_id' => 'FK_PROBE',
            'effective_from' => '2025-03-01',
            'effective_to' => '2026-02-28',
            'tax_year' => '2025/26',
            'supersedes_rule_id' => $predecessor->id,
        ]);

        $this->assertSame($predecessor->id, $successor->fresh()->supersedes_rule_id);
    }

    private function rateOn(string $date): int
    {
        return $this->repository
            ->getOn('SECTION_7C_OFFICIAL_RATE', new DateTimeImmutable($date))
            ->basisPoints();
    }
}
