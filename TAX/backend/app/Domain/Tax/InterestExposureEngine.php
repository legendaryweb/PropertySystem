<?php

namespace App\Domain\Tax;

use App\Domain\TaxRules\TaxRuleRepository;

/**
 * Personal interest-income monitoring (K §9). Resolves the age-banded
 * interest exemption and the marginal personal income-tax bracket from the
 * repository — never from hard-coded values (K §19.1) — and reports the
 * marginal rate on the incremental taxable interest (K §9.3), not an average.
 *
 * The donations exemption and the interest exemption are distinct SARS rules;
 * this engine touches only `PERSONAL_INTEREST_EXEMPTION` and
 * `PERSONAL_INCOME_TAX_BRACKETS` (K §9.1).
 */
final class InterestExposureEngine
{
    public function __construct(private readonly TaxRuleRepository $rules)
    {
    }

    public function assess(InterestExposureInput $input): InterestExposureResult
    {
        $exemption = $this->rules->getPersonalInterestExemption($input->taxYear, $input->ageBand);
        $exemptionCents = $exemption->zarCents();

        $grossInterest = $input->interestReceivedCents + $input->interestAccruedCents;
        $taxableInterest = max(0, $grossInterest - $exemptionCents);

        $incomeWithoutInterest = $input->employmentIncomeCents + $input->otherTaxableIncomeCents;
        $projectedTaxableIncome = $incomeWithoutInterest + $taxableInterest;

        $bracket = $this->rules->getPersonalIncomeTaxBracket($input->taxYear, $projectedTaxableIncome);
        $marginalRate = $bracket->matchingBracket($projectedTaxableIncome)['rate'];

        $without = $this->rules->getPersonalIncomeTaxBracket($input->taxYear, $incomeWithoutInterest);
        $rateWithoutInterest = $without->matchingBracket($incomeWithoutInterest)['rate'];

        $estimatedMarginalTax = intdiv($taxableInterest * $marginalRate, 100);

        return new InterestExposureResult(
            grossInterestCents: $grossInterest,
            exemptionCents: $exemptionCents,
            taxableInterestCents: $taxableInterest,
            projectedTaxableIncomeCents: $projectedTaxableIncome,
            marginalRatePercent: $marginalRate,
            estimatedMarginalTaxCents: $estimatedMarginalTax,
            movedIntoHigherBracket: $rateWithoutInterest < $marginalRate,
            exemptionRuleRowId: $exemption->rowId,
            bracketRuleRowId: $bracket->rowId,
            ageBand: $input->ageBand,
            label: ValueLabel::Calculated,
        );
    }
}
