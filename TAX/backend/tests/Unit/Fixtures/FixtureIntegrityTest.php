<?php

namespace Tests\Unit\Fixtures;

use App\Domain\TaxRules\TaxRuleNotFoundException;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\TaxVectors;
use Tests\Support\FakeTaxRuleRepository;
use Tests\Support\UnitTestCase;

/**
 * Fixture-integrity test: proves the catalogue JSON matches the exact values
 * recorded in deliverable K. This guards the fixtures engine tests consume
 * (M §7.3) — it is not a substitute for TaxRuleRepository integration tests.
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
    public function catalogue_resolves_k_cited_values_through_the_fake(): void
    {
        $repo = FakeTaxRuleRepository::withNonActiveOverlay();

        // K §7.1 / §8: 2026/27 natural-person donations exemption is R150,000.
        $this->assertSame(
            15_000_000,
            $repo->get('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', '2026/27')->zarCents(),
        );

        // K §9.4: R23,800 under 65. Age-banded, not a ZAR scalar.
        $this->assertSame(
            '23800.00',
            $repo->get('PERSONAL_INTEREST_EXEMPTION', '2026/27')->ageBandTable()['under_65'],
        );

        // K §6.5: official rate 7.75% on the worked 2026/27 example date.
        $this->assertSame(
            775,
            $repo->getOn('SECTION_7C_OFFICIAL_RATE', new DateTimeImmutable('2026-03-01'))->basisPoints(),
        );
    }

    #[Test]
    public function pending_review_overlay_does_not_change_the_active_exemption(): void
    {
        $repo = FakeTaxRuleRepository::withNonActiveOverlay();

        $this->assertSame(
            15_000_000,
            $repo->get('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', '2026/27')->zarCents(),
        );
    }

    #[Test]
    public function superseded_historical_year_still_resolves(): void
    {
        $repo = FakeTaxRuleRepository::withNonActiveOverlay();

        $this->assertSame(
            10_000_000,
            $repo->get('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', '2023/24')->zarCents(),
        );
    }

    #[Test]
    public function missing_rule_names_the_rule_and_year(): void
    {
        $repo = FakeTaxRuleRepository::withNonActiveOverlay();

        $this->expectException(TaxRuleNotFoundException::class);
        $this->expectExceptionMessage("No resolvable SARS rule 'NO_SUCH_RULE' for tax year 2026/27.");

        $repo->get('NO_SUCH_RULE', '2026/27');
    }
}
