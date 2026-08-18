<?php

namespace Tests\Unit\Fixtures;

use App\Domain\TaxRules\TaxRuleNotFoundException;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\TaxVectors;
use Tests\Support\FakeTaxRuleRepository;
use Tests\Support\UnitTestCase;

/**
 * Fixture-guard tests: prove the seeded vectors and SARS rule JSON match the
 * exact values recorded in deliverable K, and that the fixture-backed fake
 * resolves those values through the real `RuleResolution` value object.
 *
 * This is a fixture guard (M §7.3), not a substitute for the integration
 * suite that proves the real `TaxRuleRepository` against the `_testing`
 * database (tests/Integration/TaxRuleRepositoryTest.php).
 */
final class FixtureIntegrityTest extends UnitTestCase
{
    private FakeTaxRuleRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repo = new FakeTaxRuleRepository(dirname(__DIR__, 2).'/Fixtures/SarsRules');
    }

    #[Test]
    public function section_7c_vector_matches_k_6_5(): void
    {
        $v = TaxVectors::SECTION_7C_LOAN;

        $this->assertSame(18_000_000, $v['principal_cents']);
        $this->assertSame(400, $v['actual_rate_bps']);
        $this->assertSame(775, $v['official_rate_bps']);
        $this->assertSame(720_000, $v['interest_actual_cents']);
        $this->assertSame(1_395_000, $v['interest_official_cents']);
        $this->assertSame(675_000, $v['deemed_donation_cents']);
    }

    #[Test]
    public function donations_bands_match_k_8(): void
    {
        $this->assertSame(
            [10_500_000, 12_750_000, 14_250_000, 15_000_000],
            TaxVectors::DONATIONS_BANDS['defaults'],
        );
    }

    #[Test]
    public function interest_exemption_matches_k_9_4(): void
    {
        $this->assertSame(2_380_000, TaxVectors::INTEREST_EXEMPTION['natural_person_cents']);
    }

    #[Test]
    public function the_fake_resolves_the_2026_27_donations_exemption_to_k_cents(): void
    {
        // R150,000 (K §7.1) stored as the seeder's decimal string "150000.00"
        // with unit ZAR, resolved through the real RuleResolution::zarCents().
        $rule = $this->repo->get('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', '2026/27');

        $this->assertSame('ZAR', $rule->unit);
        $this->assertSame(15_000_000, $rule->zarCents());
    }

    #[Test]
    public function the_fake_resolves_the_2026_27_interest_exemption_age_bands(): void
    {
        // K §9.4: R23,800 under 65 (stored as the age-banded JSON string).
        $rule = $this->repo->get('PERSONAL_INTEREST_EXEMPTION', '2026/27');

        $this->assertSame(['under_65' => '23800.00', '65_and_over' => '34500.00'], $rule->json());
    }

    #[Test]
    public function the_fake_resolves_the_official_rate_by_date(): void
    {
        // Mirrors the seeder's period splits: 9.00% in Oct 2024, 7.75% in
        // early 2026, 8.00% from Jun 2026 (K §4.3 resolution by date, not latest).
        $this->assertSame(900, $this->repo->getOfficialInterestRate('ZAR', CarbonImmutable::parse('2024-10-15'))->basisPoints());
        $this->assertSame(775, $this->repo->getOfficialInterestRate('ZAR', CarbonImmutable::parse('2026-03-01'))->basisPoints());
        $this->assertSame(800, $this->repo->getOn('SECTION_7C_OFFICIAL_RATE', CarbonImmutable::parse('2026-08-15'))->basisPoints());
    }

    #[Test]
    public function the_fake_throws_the_production_exception_on_a_missing_rule(): void
    {
        $this->expectException(TaxRuleNotFoundException::class);
        $this->expectExceptionMessage("No active SARS rule 'DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION' for tax year 2020/21.");

        $this->repo->get('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', '2020/21');
    }
}
