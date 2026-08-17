<?php

namespace Tests\Unit\Fixtures;

use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\TaxVectors;
use Tests\Support\FakeTaxRuleRepository;
use Tests\Support\UnitTestCase;

/**
 * Fixture-integrity test: proves the seeded vectors and SARS rule JSON match
 * the exact values recorded in deliverable K. This is not a substitute for
 * production tests — it guards the fixtures those tests consume, so a doc/fixture
 * drift is caught before an engine asserts against it (M §7.3).
 */
final class FixtureIntegrityTest extends UnitTestCase
{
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
    public function sars_rule_fixture_exposes_known_values(): void
    {
        $repo = new FakeTaxRuleRepository(dirname(__DIR__, 2).'/Fixtures/SarsRules');

        $this->assertSame(15_000_000, $repo->get('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', '2026/27')['value_cents']);
        $this->assertSame(2_380_000, $repo->get('PERSONAL_INTEREST_EXEMPTION', '2026/27')['value_cents']);
        $this->assertSame(775, $repo->get('SECTION_7C_OFFICIAL_RATE', '2026/27')['value_bps']);
        $this->assertSame(
            [10_500_000, 12_750_000, 14_250_000, 15_000_000],
            $repo->get('DONATIONS_THRESHOLD_BANDS', '2026/27')['bands_cents'],
        );
    }
}
