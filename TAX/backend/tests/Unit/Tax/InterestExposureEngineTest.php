<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\InterestExposureEngine;
use App\Domain\Tax\InterestExposureInput;
use App\Domain\Tax\ValueLabel;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\TaxVectors;
use Tests\Support\FakeTaxRuleRepository;
use Tests\Support\UnitTestCase;

/**
 * K §9 — personal interest-income monitoring, pinned to the K §9.4 exemption
 * and the 2026/27 marginal brackets.
 */
final class InterestExposureEngineTest extends UnitTestCase
{
    #[Test]
    public function resolves_the_age_banded_exemption(): void
    {
        $engine = $this->engine();

        $under65 = $engine->assess($this->input(ageBand: 'under_65'));
        $this->assertSame(2_380_000, $under65->exemptionCents);

        $over65 = $engine->assess($this->input(ageBand: '65_and_over'));
        $this->assertSame(3_450_000, $over65->exemptionCents);
    }

    #[Test]
    public function the_wording_resolves_the_figure_and_age_band(): void
    {
        $result = $this->engine()->assess($this->input(ageBand: 'under_65'));

        $wording = $result->wording();

        $this->assertStringContainsString('Current SARS interest exemption is R23,800.00', $wording);
        $this->assertStringContainsString('for an individual under 65', $wording);
        $this->assertStringContainsString('may be taxable', $wording);
        $this->assertStringNotContainsString('may not exceed', $wording);
    }

    #[Test]
    public function interest_at_or_below_the_exemption_is_not_taxable(): void
    {
        $result = $this->engine()->assess($this->input(
            interestReceivedCents: 2_380_000,
        ));

        $this->assertSame(2_380_000, $result->grossInterestCents);
        $this->assertSame(0, $result->taxableInterestCents);
        $this->assertSame(0, $result->estimatedMarginalTaxCents);
    }

    #[Test]
    public function interest_above_the_exemption_is_taxable(): void
    {
        $result = $this->engine()->assess($this->input(
            interestReceivedCents: 2_000_000,
            interestAccruedCents: 1_000_000,
        ));

        $this->assertSame(3_000_000, $result->grossInterestCents);
        $this->assertSame(620_000, $result->taxableInterestCents);
    }

    #[Test]
    public function reports_the_marginal_rate_on_the_incremental_interest(): void
    {
        $result = $this->engine()->assess($this->input(
            interestReceivedCents: 2_000_000,
            interestAccruedCents: 1_000_000,
            employmentIncomeCents: 20_000_000,
        ));

        // R200,000 employment + R6,200 taxable interest = R206,200 → still 18%.
        $this->assertSame(20_620_000, $result->projectedTaxableIncomeCents);
        $this->assertSame(18, $result->marginalRatePercent);
        $this->assertSame(111_600, $result->estimatedMarginalTaxCents);
        $this->assertFalse($result->movedIntoHigherBracket);
    }

    #[Test]
    public function detects_when_interest_moves_income_into_a_higher_bracket(): void
    {
        $result = $this->engine()->assess($this->input(
            interestReceivedCents: 3_380_000,
            employmentIncomeCents: 24_000_000,
        ));

        // R240,000 employment is 18%; + R10,000 taxable interest = R250,000 → 26%.
        $this->assertSame(1_000_000, $result->taxableInterestCents);
        $this->assertSame(25_000_000, $result->projectedTaxableIncomeCents);
        $this->assertSame(26, $result->marginalRatePercent);
        $this->assertSame(260_000, $result->estimatedMarginalTaxCents);
        $this->assertTrue($result->movedIntoHigherBracket);
    }

    #[Test]
    public function the_interest_and_donations_exemptions_resolve_independently(): void
    {
        $rules = new FakeTaxRuleRepository();

        $donations = $rules->get('DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION', '2026/27');
        $interest = $rules->getPersonalInterestExemption('2026/27', 'under_65');

        $this->assertNotSame($donations->zarCents(), $interest->zarCents());
        $this->assertNotSame($donations->ruleId, $interest->ruleId);
        $this->assertNotSame($donations->rowId, $interest->rowId);
    }

    #[Test]
    public function a_result_records_the_rule_rows_it_resolved_and_is_calculated(): void
    {
        $result = $this->engine()->assess($this->input());

        $this->assertNotSame('', $result->exemptionRuleRowId);
        $this->assertNotSame('', $result->bracketRuleRowId);
        $this->assertSame(ValueLabel::Calculated, $result->label);
    }

    private function engine(): InterestExposureEngine
    {
        return new InterestExposureEngine(new FakeTaxRuleRepository());
    }

    private function input(
        string $ageBand = 'under_65',
        int $interestReceivedCents = 0,
        int $interestAccruedCents = 0,
        int $employmentIncomeCents = 0,
        int $otherTaxableIncomeCents = 0,
    ): InterestExposureInput {
        return new InterestExposureInput(
            taxYear: TaxVectors::INTEREST_EXEMPTION['tax_year'],
            ageBand: $ageBand,
            interestReceivedCents: $interestReceivedCents,
            interestAccruedCents: $interestAccruedCents,
            employmentIncomeCents: $employmentIncomeCents,
            otherTaxableIncomeCents: $otherTaxableIncomeCents,
        );
    }
}
