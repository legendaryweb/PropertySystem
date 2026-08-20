<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\BorrowerType;
use App\Domain\Tax\ScenarioEngine;
use App\Domain\Tax\ScenarioInput;
use App\Domain\Tax\ScenarioResult;
use App\Domain\Tax\ValueLabel;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FakeTaxRuleRepository;
use Tests\Support\UnitTestCase;

/**
 * K §10 — the loan optimisation analysis, comparing scenarios A/B/C/D. The
 * analysis window is 2026-06-01 → 2027-02-28 (273 days) so the official rate
 * is a constant 8.00% and scenario C resolves to exactly zero deemed donation.
 */
final class ScenarioEngineTest extends UnitTestCase
{
    private const FROM = '2026-06-01';
    private const TO = '2027-02-28';
    private const AS_OF = '2026-06-01';

    #[Test]
    public function produces_all_four_scenarios_in_order_without_preference(): void
    {
        $results = $this->engine()->analyse($this->input());

        $this->assertSame(['A', 'B', 'C', 'D'], array_column($results, 'scenario'));
        $this->assertSame([0, 400, 800, 900], array_column($results, 'rateBps'));
    }

    #[Test]
    public function raising_the_rate_reduces_seven_c_exposure(): void
    {
        $results = $this->engine()->analyse($this->input(principalCents: 18_000_000));

        $deemed = static fn (ScenarioResult $r): int => $r->section7cDeemedDonationCents;

        $this->assertSame(1_077_041, $deemed($results[0])); // A: 0%
        $this->assertSame(538_520, $deemed($results[1]));   // B: 4%
        $this->assertSame(0, $deemed($results[2]));         // C: official 8%
        $this->assertSame(0, $deemed($results[3]));         // D: 9%
    }

    #[Test]
    public function raising_the_rate_increases_taxable_interest_in_the_same_comparison(): void
    {
        $results = $this->engine()->analyse($this->input(principalCents: 250_000_000));

        $this->assertSame(0, $results[0]->additionalTaxablePersonalIncomeCents);
        $this->assertSame(5_099_452, $results[1]->additionalTaxablePersonalIncomeCents);

        // Two-sided trade-off in one comparison: less 7C exposure, more taxable interest.
        $this->assertLessThan($results[0]->section7cDeemedDonationCents, $results[1]->section7cDeemedDonationCents);
        $this->assertGreaterThan(
            $results[0]->additionalTaxablePersonalIncomeCents,
            $results[1]->additionalTaxablePersonalIncomeCents,
        );
    }

    #[Test]
    public function the_thirteen_figures_are_computed_for_a_scenario(): void
    {
        $result = $this->engine()->analyse($this->input(principalCents: 18_000_000))[1]; // B: 4%

        $this->assertSame(538_521, $result->annualContractualInterestCents);
        $this->assertSame(538_521, $result->companyInterestExpenseCents);
        $this->assertSame(145_400, $result->potentialCompanyTaxEffectCents);
        $this->assertSame(538_521, $result->personalInterestIncomeCents);
        $this->assertSame(538_521, $result->personalInterestExemptionUsedCents);
        $this->assertSame(0, $result->additionalTaxablePersonalIncomeCents);
        $this->assertSame(0, $result->estimatedPersonalIncomeTaxEffectCents);
        $this->assertSame(538_520, $result->section7cDeemedDonationCents);
        $this->assertSame(538_520, $result->donationsExemptionUsedCents);
        $this->assertSame(0, $result->potentialDonationsTaxCents);
        $this->assertSame(-393_121, $result->netCompanyCashImpactCents);
        $this->assertSame(538_521, $result->netPersonalCashImpactCents);
        $this->assertSame(-145_400, $result->netEstimatedTaxImpactCents);
        $this->assertSame(ValueLabel::Projected, $result->label);
    }

    #[Test]
    public function borrower_type_selects_the_company_or_trust_tax_rate(): void
    {
        $company = $this->engine()->analyse($this->input(
            principalCents: 18_000_000,
            borrowerType: BorrowerType::Company,
        ))[1];
        $trust = $this->engine()->analyse($this->input(
            principalCents: 18_000_000,
            borrowerType: BorrowerType::Trust,
        ))[1];

        $this->assertSame(145_400, $company->potentialCompanyTaxEffectCents); // 27%
        $this->assertSame(242_334, $trust->potentialCompanyTaxEffectCents);   // 45%
    }

    #[Test]
    public function an_unknown_connected_person_marks_every_scenario_requires_review(): void
    {
        $results = $this->engine()->analyse($this->input(connectedPerson: null));

        foreach ($results as $result) {
            $this->assertSame(ValueLabel::RequiresReview, $result->label);
        }
    }

    private function engine(): ScenarioEngine
    {
        return new ScenarioEngine(new FakeTaxRuleRepository());
    }

    private function input(
        int $principalCents = 18_000_000,
        int $contractualRateBps = 400,
        int $userDefinedRateBps = 900,
        ?bool $connectedPerson = true,
        BorrowerType $borrowerType = BorrowerType::Company,
    ): ScenarioInput {
        return new ScenarioInput(
            principalCents: $principalCents,
            contractualRateBps: $contractualRateBps,
            userDefinedRateBps: $userDefinedRateBps,
            from: new DateTimeImmutable(self::FROM),
            to: new DateTimeImmutable(self::TO),
            asOf: new DateTimeImmutable(self::AS_OF),
            taxYear: '2026/27',
            ageBand: 'under_65',
            employmentIncomeCents: 0,
            otherTaxableIncomeCents: 0,
            donationsAlreadyUsingExemptionCents: 0,
            connectedPerson: $connectedPerson,
            borrowerType: $borrowerType,
        );
    }
}
