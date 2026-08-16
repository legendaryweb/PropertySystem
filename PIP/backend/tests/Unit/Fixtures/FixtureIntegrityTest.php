<?php

namespace Tests\Unit\Fixtures;

use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Fixtures\Vectors\TaxVectors;
use Tests\Support\FakeTaxRuleRepository;
use Tests\Support\UnitTestCase;

/**
 * Fixture-integrity test: proves the seeded vectors and SARS rule JSON match
 * the exact values recorded in the architecture deliverables (K, L, C). This is
 * not a substitute for production tests — it guards the fixtures those tests
 * consume, so a doc/drift is caught before an engine asserts against it.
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
    public function pmd_cash_flow_matches_l_6_1(): void
    {
        $v = PmdVectors::CASH_FLOW_6_1;

        $this->assertSame(950_000, $v['vacancy_adjusted_rental_cents']);
        $this->assertSame(310_000, $v['operating_expenses_cents']);
        $this->assertSame(640_000, $v['net_operating_income_cents']);
        $this->assertSame(590_000, $v['bond_interest_cents']);
        $this->assertSame(50_000, $v['profit_after_interest_cents']);
        $this->assertSame(140_000, $v['bond_capital_repayment_cents']);
        $this->assertSame(730_000, $v['total_bond_payment_cents']);
        $this->assertSame(-90_000, $v['net_cash_flow_cents']);
    }

    #[Test]
    public function bond_rate_change_matches_c_6_2b(): void
    {
        $v = PmdVectors::BOND_RATE_CHANGE;

        $this->assertSame(50, $v['rate_change_bps']);
        $this->assertSame(-90_000, $v['net_cash_flow_before_cents']);
        $this->assertSame(-115_000, $v['net_cash_flow_after_cents']);
        $this->assertSame(14, $v['months_to_capacity_before']);
        $this->assertSame(17, $v['months_to_capacity_after']);
        $this->assertSame('HEALTHY', $v['strategy_before']);
        $this->assertSame('WATCH', $v['strategy_after']);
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
