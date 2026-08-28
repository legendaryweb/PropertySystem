<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\LineDirection;
use App\Domain\Tax\TaxpayerFacts;
use App\Domain\Tax\ValueLabel;
use App\Domain\Tax\YearEndEstimateEngine;
use App\Domain\Tax\YearEndEstimateInput;
use App\Domain\Tax\YearEndLine;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\TaxVectors;
use Tests\Support\FakeTaxRuleRepository;
use Tests\Support\UnitTestCase;

/**
 * Year-end estimate engine, pinned to catalogue-backed vectors.
 */
final class YearEndEstimateEngineTest extends UnitTestCase
{
    #[Test]
    public function personal_employment_in_the_first_band_matches_the_worked_example(): void
    {
        $v = TaxVectors::YEAR_END_BASIC;
        $result = $this->engine()->estimate($this->personalInput(
            employmentCents: $v['employment_cents'],
        ));

        $this->assertSame($v['tax_before_credits_cents'], $result->taxBeforeCreditsCents);
        $this->assertSame($v['rebate_cents'], $result->rebateCents);
        $this->assertSame(0, $result->msftcCents);
        $this->assertSame(0, $result->amtcCents);
        $this->assertSame($v['tax_payable_cents'], $result->taxPayableCents);
        $this->assertSame(ValueLabel::Calculated, $result->label);
        $this->assertNotEmpty($result->ruleRowIds);
    }

    #[Test]
    public function twelve_months_of_main_member_msftc_reduces_the_bill_to_zero(): void
    {
        $v = TaxVectors::YEAR_END_MSFTC;
        $result = $this->engine()->estimate($this->personalInput(
            employmentCents: $v['employment_cents'],
            memberMonths: $v['member_months'],
        ));

        $this->assertSame($v['msftc_cents'], $result->msftcCents);
        $this->assertSame($v['tax_payable_cents'], $result->taxPayableCents);
    }

    #[Test]
    public function disability_amtc_uses_the_catalogue_rate_not_a_hardcoded_fraction(): void
    {
        $v = TaxVectors::YEAR_END_DISABILITY_AMTC;
        $result = $this->engine()->estimate($this->personalInput(
            employmentCents: $v['employment_cents'],
            hasDisability: true,
            qualifyingMedicalCents: $v['qualifying_medical_cents'],
        ));

        $this->assertSame($v['tax_before_credits_cents'], $result->taxBeforeCreditsCents);
        $this->assertSame($v['rebate_cents'], $result->rebateCents);
        $this->assertSame($v['amtc_cents'], $result->amtcCents);
        $this->assertSame($v['tax_payable_cents'], $result->taxPayableCents);
    }

    #[Test]
    public function standard_amtc_applies_only_above_the_catalogue_income_floor(): void
    {
        $v = TaxVectors::YEAR_END_STANDARD_AMTC;
        $result = $this->engine()->estimate($this->personalInput(
            employmentCents: $v['employment_cents'],
            qualifyingMedicalCents: $v['qualifying_medical_cents'],
        ));

        $this->assertSame($v['amtc_cents'], $result->amtcCents);
        $this->assertSame($v['tax_payable_cents'], $result->taxPayableCents);
        $this->assertSame(ValueLabel::Calculated, $result->label);
    }

    #[Test]
    public function a_rental_interest_outflow_reduces_taxable_income(): void
    {
        $v = TaxVectors::YEAR_END_BASIC;
        $result = $this->engine()->estimate(new YearEndEstimateInput(
            profileType: 'personal',
            taxYear: $v['tax_year'],
            asOf: new DateTimeImmutable($v['as_of']),
            facts: new TaxpayerFacts(
                dateOfBirth: new DateTimeImmutable($v['date_of_birth']),
                hasDisability: false,
                medicalSchemeMemberMonths: 0,
                medicalSchemeDependants: 0,
            ),
            lines: [
                new YearEndLine('RENTAL', LineDirection::Inflow, 10_000_000, false),
                new YearEndLine('RENTAL_INTEREST', LineDirection::Outflow, 2_000_000, true),
            ],
        ));

        $this->assertSame(10_000_000, $result->incomeCents);
        $this->assertSame(2_000_000, $result->deductionCents);
        $this->assertSame(8_000_000, $result->taxableIncomeCents);
    }

    #[Test]
    public function missing_date_of_birth_applies_only_the_primary_rebate_and_flags_review(): void
    {
        $v = TaxVectors::YEAR_END_BASIC;
        $result = $this->engine()->estimate($this->personalInput(
            employmentCents: $v['employment_cents'],
            dateOfBirth: null,
        ));

        $this->assertSame($v['rebate_cents'], $result->rebateCents);
        $this->assertSame(ValueLabel::RequiresReview, $result->label);
        $this->assertNotNull($result->wording);
    }

    #[Test]
    public function a_company_profile_uses_the_published_company_rate(): void
    {
        $v = TaxVectors::YEAR_END_COMPANY;
        $result = $this->engine()->estimate(new YearEndEstimateInput(
            profileType: 'business',
            taxYear: '2026/27',
            asOf: new DateTimeImmutable($v['as_of']),
            facts: new TaxpayerFacts(null, false, 0, 0),
            lines: [
                new YearEndLine('RENTAL', LineDirection::Inflow, $v['income_cents'], false),
            ],
        ));

        $this->assertSame($v['tax_payable_cents'], $result->taxPayableCents);
        $this->assertSame(0, $result->rebateCents);
        $this->assertSame(ValueLabel::Calculated, $result->label);
    }

    #[Test]
    public function bond_capital_is_not_deductible(): void
    {
        $result = $this->engine()->estimate(new YearEndEstimateInput(
            profileType: 'personal',
            taxYear: '2026/27',
            asOf: new DateTimeImmutable('2027-02-28'),
            facts: new TaxpayerFacts(new DateTimeImmutable('1986-06-15'), false, 0, 0),
            lines: [
                new YearEndLine('RENTAL', LineDirection::Inflow, 10_000_000, false),
                new YearEndLine('RENTAL_CAPITAL', LineDirection::Outflow, 4_000_000, false),
            ],
        ));

        $this->assertSame(0, $result->deductionCents);
        $this->assertSame(10_000_000, $result->taxableIncomeCents);
    }

    private function engine(): YearEndEstimateEngine
    {
        return new YearEndEstimateEngine(new FakeTaxRuleRepository);
    }

    private function personalInput(
        int $employmentCents,
        ?string $dateOfBirth = '1986-06-15',
        bool $hasDisability = false,
        int $memberMonths = 0,
        int $qualifyingMedicalCents = 0,
    ): YearEndEstimateInput {
        $lines = [
            new YearEndLine('EMPLOYMENT', LineDirection::Inflow, $employmentCents, false),
        ];
        if ($qualifyingMedicalCents > 0) {
            $lines[] = new YearEndLine(
                'MEDICAL_QUALIFYING_EXPENSE',
                LineDirection::Outflow,
                $qualifyingMedicalCents,
                false,
            );
        }

        return new YearEndEstimateInput(
            profileType: 'personal',
            taxYear: '2026/27',
            asOf: new DateTimeImmutable('2027-02-28'),
            facts: new TaxpayerFacts(
                dateOfBirth: $dateOfBirth === null ? null : new DateTimeImmutable($dateOfBirth),
                hasDisability: $hasDisability,
                medicalSchemeMemberMonths: $memberMonths,
                medicalSchemeDependants: 0,
            ),
            lines: $lines,
        );
    }
}
