<?php

namespace Tests\Unit\TaxRules;

use App\Domain\TaxRules\AmbiguousRuleResolutionException;
use App\Domain\TaxRules\TaxRuleNotFoundException;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FakeTaxRuleRepository;
use Tests\Support\UnitTestCase;

final class FakeTaxRuleRepositoryTest extends UnitTestCase
{
    #[Test]
    public function official_rate_edges_are_inclusive_and_do_not_use_latest(): void
    {
        $repo = new FakeTaxRuleRepository;

        $this->assertSame(800, $repo->getOn('SECTION_7C_OFFICIAL_RATE', new DateTimeImmutable('2025-11-30'))->basisPoints());
        $this->assertSame(775, $repo->getOn('SECTION_7C_OFFICIAL_RATE', new DateTimeImmutable('2025-12-01'))->basisPoints());
        $this->assertSame(775, $repo->getOn('SECTION_7C_OFFICIAL_RATE', new DateTimeImmutable('2026-05-31'))->basisPoints());
        $this->assertSame(800, $repo->getOn('SECTION_7C_OFFICIAL_RATE', new DateTimeImmutable('2026-06-01'))->basisPoints());
    }

    #[Test]
    public function overlapping_correction_prefers_the_active_value(): void
    {
        $repo = new FakeTaxRuleRepository(
            null,
            dirname(__DIR__, 2).'/Fixtures/SarsRules/correction_overlay.json',
        );

        $this->assertSame(
            15_000_000,
            $repo->get('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', '2026/27')->zarCents(),
        );
    }

    #[Test]
    public function two_superseded_rows_for_the_same_year_are_ambiguous(): void
    {
        $repo = new FakeTaxRuleRepository(
            null,
            dirname(__DIR__, 2).'/Fixtures/SarsRules/correction_overlay.json',
        );

        $this->expectException(AmbiguousRuleResolutionException::class);
        $this->expectExceptionMessage("Ambiguous SARS rule 'AMBIGUOUS_PROBE' for tax year 2020/21: 2 resolvable rows.");

        $repo->get('AMBIGUOUS_PROBE', '2020/21');
    }

    #[Test]
    public function missing_date_names_the_rule_and_date(): void
    {
        $repo = new FakeTaxRuleRepository;

        $this->expectException(TaxRuleNotFoundException::class);
        $this->expectExceptionMessage("No resolvable SARS rule 'SECTION_7C_OFFICIAL_RATE' on 2020-01-01.");

        $repo->getOn('SECTION_7C_OFFICIAL_RATE', new DateTimeImmutable('2020-01-01'));
    }
}
