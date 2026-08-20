<?php

namespace App\Domain\Tax;

use App\Domain\TaxRules\TaxRuleRepository;

/**
 * Loan optimisation analysis (K §10). Compares four scenarios — A (0%),
 * B (current contractual rate), C (official SARS rate) and D (user-defined) —
 * each producing the thirteen-figure output list. It composes the section 7C,
 * interest-exposure and donations engines; it does not reimplement them.
 *
 * The engine presents the trade-off and never prefers a rate: raising the
 * rate reduces section 7C exposure while increasing the lender's taxable
 * interest, and that two-sidedness is the point (K §10). All SARS values are
 * resolved through the repository (K §19.1).
 */
final class ScenarioEngine
{
    public function __construct(private readonly TaxRuleRepository $rules)
    {
    }

    /**
     * @return list<ScenarioResult>  scenarios A, B, C, D in order
     */
    public function analyse(ScenarioInput $input): array
    {
        $officialRateBps = $this->rules->getOfficialInterestRate('ZAR', $input->asOf)->basisPoints();

        return [
            $this->scenario($input, 'A', 0),
            $this->scenario($input, 'B', $input->contractualRateBps),
            $this->scenario($input, 'C', $officialRateBps),
            $this->scenario($input, 'D', $input->userDefinedRateBps),
        ];
    }

    private function scenario(ScenarioInput $input, string $scenario, int $rateBps): ScenarioResult
    {
        $days = DayCount::days($input->from, $input->to->modify('+1 day'));

        $annualInterest = Interest::accrued($input->principalCents, $rateBps, $days);

        $borrowerRateBps = $this->rules
            ->getOn($this->borrowerRuleId($input->borrowerType), $input->asOf)
            ->basisPoints();
        $companyTaxEffect = intdiv($annualInterest * $borrowerRateBps, Interest::RATE_DENOMINATOR);

        $personalInterestIncome = $annualInterest;

        $exemptionCents = $this->rules
            ->getPersonalInterestExemption($input->taxYear, $input->ageBand)
            ->zarCents();
        $exemptionUsed = min($exemptionCents, $personalInterestIncome);
        $additionalTaxable = max(0, $personalInterestIncome - $exemptionCents);

        $projectedIncome = $input->employmentIncomeCents
            + $input->otherTaxableIncomeCents
            + $additionalTaxable;
        $bracket = $this->rules->getPersonalIncomeTaxBracket($input->taxYear, $projectedIncome);
        $marginalRate = $bracket->matchingBracket($projectedIncome)['rate'];
        $personalTax = intdiv($additionalTaxable * $marginalRate, 100);

        $deemed = (new Section7cEngine($this->rules))->calculate(new Section7cInput(
            segments: $this->segments($input),
            contractualRateBps: $rateBps,
            connectedPerson: $input->connectedPerson,
        ))->deemedDonationCents;

        $donations = (new DonationsAllowanceTracker($this->rules))->assess(
            $input->taxYear,
            $input->asOf,
            $deemed,
            $input->donationsAlreadyUsingExemptionCents,
        );
        $donationsExemptionUsed = $deemed - $donations->taxableDonationCents;

        $netCompanyCash = $companyTaxEffect - $annualInterest;
        $netPersonalCash = $personalInterestIncome - $personalTax;
        $netTaxImpact = $personalTax + $donations->donationsTaxCents - $companyTaxEffect;

        return new ScenarioResult(
            scenario: $scenario,
            rateBps: $rateBps,
            annualContractualInterestCents: $annualInterest,
            companyInterestExpenseCents: $annualInterest,
            potentialCompanyTaxEffectCents: $companyTaxEffect,
            personalInterestIncomeCents: $personalInterestIncome,
            personalInterestExemptionUsedCents: $exemptionUsed,
            additionalTaxablePersonalIncomeCents: $additionalTaxable,
            estimatedPersonalIncomeTaxEffectCents: $personalTax,
            section7cDeemedDonationCents: $deemed,
            donationsExemptionUsedCents: $donationsExemptionUsed,
            potentialDonationsTaxCents: $donations->donationsTaxCents,
            netCompanyCashImpactCents: $netCompanyCash,
            netPersonalCashImpactCents: $netPersonalCash,
            netEstimatedTaxImpactCents: $netTaxImpact,
            label: $input->connectedPerson === null ? ValueLabel::RequiresReview : ValueLabel::Projected,
        );
    }

    private function borrowerRuleId(BorrowerType $type): string
    {
        return match ($type) {
            BorrowerType::Company => 'COMPANY_INCOME_TAX_RATE',
            BorrowerType::Trust => 'TRUST_INCOME_TAX_RATE',
        };
    }

    /**
     * @return list<LoanForecastSegment>
     */
    private function segments(ScenarioInput $input): array
    {
        $term = new LoanTerm($input->principalCents, $input->contractualRateBps, $input->from, $input->to);

        return (new LoanForecastEngine())->forecast($term)->segments;
    }
}
