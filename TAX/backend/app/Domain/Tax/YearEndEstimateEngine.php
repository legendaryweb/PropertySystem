<?php

namespace App\Domain\Tax;

use App\Domain\TaxRules\RuleResolution;
use App\Domain\TaxRules\TaxRuleRepository;
use DateTimeImmutable;

/**
 * Running year-end outcome from confirmed lines + taxpayer facts.
 *
 * Every SARS figure is resolved through TaxRuleRepository. There is no
 * `if ($donation > 150000)` and no 33.3% literal (K §19.1).
 *
 * Personal: PIT brackets − rebates − MSFTC − AMTC, floored at zero.
 * Business / trust: the published entity rate on taxable income.
 */
final class YearEndEstimateEngine
{
    public function __construct(private readonly TaxRuleRepository $rules) {}

    public function estimate(YearEndEstimateInput $input): YearEndEstimate
    {
        $income = 0;
        $deductions = 0;
        $qualifyingMedical = 0;

        foreach ($input->lines as $line) {
            if ($line->direction === LineDirection::Inflow) {
                $income += $line->amountCents;

                continue;
            }

            if ($line->deductible) {
                $deductions += $line->amountCents;
            }

            if ($line->code === 'MEDICAL_QUALIFYING_EXPENSE') {
                $qualifyingMedical += $line->amountCents;
            }
        }

        $taxable = max(0, $income - $deductions);
        $ruleRowIds = [];

        if ($input->profileType === 'personal') {
            return $this->personal($input, $income, $deductions, $taxable, $qualifyingMedical, $ruleRowIds);
        }

        $rateId = $input->profileType === 'trust'
            ? 'TRUST_INCOME_TAX_RATE'
            : 'COMPANY_INCOME_TAX_RATE';

        $rate = $this->rules->getOn($rateId, $input->asOf);
        $ruleRowIds[] = $rate->rowId;
        $tax = $this->percentOf($taxable, $rate->basisPoints());

        return new YearEndEstimate(
            incomeCents: $income,
            deductionCents: $deductions,
            taxableIncomeCents: $taxable,
            taxBeforeCreditsCents: $tax,
            rebateCents: 0,
            msftcCents: 0,
            amtcCents: 0,
            taxPayableCents: $tax,
            label: ValueLabel::Calculated,
            ruleRowIds: array_values(array_unique($ruleRowIds)),
            wording: null,
        );
    }

    /**
     * @param  list<string>  $ruleRowIds
     */
    private function personal(
        YearEndEstimateInput $input,
        int $income,
        int $deductions,
        int $taxable,
        int $qualifyingMedical,
        array $ruleRowIds,
    ): YearEndEstimate {
        $brackets = $this->rules->getPersonalIncomeTaxBracket($input->taxYear, $taxable);
        $ruleRowIds[] = $brackets->rowId;
        $beforeCredits = $this->progressiveTax($brackets, $taxable);

        [$rebates, $rebateRows, $wording] = $this->rebates($input);
        array_push($ruleRowIds, ...$rebateRows);

        $afterRebates = max(0, $beforeCredits - $rebates);

        $msftc = $this->msftc($input, $ruleRowIds);
        $amtc = $this->amtc($input, $taxable, $qualifyingMedical, $ruleRowIds);

        $payable = max(0, $afterRebates - $msftc - $amtc);

        $label = $wording === null ? ValueLabel::Calculated : ValueLabel::RequiresReview;

        return new YearEndEstimate(
            incomeCents: $income,
            deductionCents: $deductions,
            taxableIncomeCents: $taxable,
            taxBeforeCreditsCents: $beforeCredits,
            rebateCents: $rebates,
            msftcCents: $msftc,
            amtcCents: $amtc,
            taxPayableCents: $payable,
            label: $label,
            ruleRowIds: array_values(array_unique($ruleRowIds)),
            wording: $wording,
        );
    }

    /**
     * @return array{0: int, 1: list<string>, 2: string|null}
     */
    private function rebates(YearEndEstimateInput $input): array
    {
        $primary = $this->rules->get('PERSONAL_REBATE_PRIMARY', $input->taxYear);
        $total = $primary->zarCents();
        $rows = [$primary->rowId];

        $dob = $input->facts->dateOfBirth;
        if ($dob === null) {
            return [
                $total,
                $rows,
                'Date of birth is missing, so only the primary rebate is applied. Age-banded rebates require review.',
            ];
        }

        $age = (int) $dob->diff($input->asOf)->y;

        $secondaryAge = $this->rules->getOn('PERSONAL_REBATE_SECONDARY_AGE', $input->asOf);
        $rows[] = $secondaryAge->rowId;

        if ($age >= $secondaryAge->countValue()) {
            $secondary = $this->rules->get('PERSONAL_REBATE_SECONDARY', $input->taxYear);
            $total += $secondary->zarCents();
            $rows[] = $secondary->rowId;
        }

        $tertiaryAge = $this->rules->getOn('PERSONAL_REBATE_TERTIARY_AGE', $input->asOf);
        $rows[] = $tertiaryAge->rowId;

        if ($age >= $tertiaryAge->countValue()) {
            $tertiary = $this->rules->get('PERSONAL_REBATE_TERTIARY', $input->taxYear);
            $total += $tertiary->zarCents();
            $rows[] = $tertiary->rowId;
        }

        return [$total, $rows, null];
    }

    /**
     * @param  list<string>  $ruleRowIds
     */
    private function msftc(YearEndEstimateInput $input, array &$ruleRowIds): int
    {
        $months = $input->facts->medicalSchemeMemberMonths;
        if ($months <= 0) {
            return 0;
        }

        $table = $this->rules->get('MEDICAL_TAX_CREDIT', $input->taxYear);
        $ruleRowIds[] = $table->rowId;
        $members = $table->perMemberTable();

        $main = $this->zarStringToCents($members['main_member']);
        $first = $this->zarStringToCents($members['first_dependant']);
        $additional = $this->zarStringToCents($members['additional_dependant']);

        $dependants = max(0, $input->facts->medicalSchemeDependants);
        $monthly = $main;
        if ($dependants >= 1) {
            $monthly += $first;
            $monthly += $additional * ($dependants - 1);
        }

        return $monthly * $months;
    }

    /**
     * @param  list<string>  $ruleRowIds
     */
    private function amtc(
        YearEndEstimateInput $input,
        int $taxable,
        int $qualifyingMedical,
        array &$ruleRowIds,
    ): int {
        if ($qualifyingMedical <= 0) {
            return 0;
        }

        $useDisabilityRate = $input->facts->hasDisability
            || $this->meetsSecondaryAge($input, $ruleRowIds);

        if ($useDisabilityRate) {
            $rate = $this->rules->getOn('DISABILITY_MEDICAL_RULES', $input->asOf);
            $ruleRowIds[] = $rate->rowId;

            return $this->percentOf($qualifyingMedical, $rate->basisPoints());
        }

        $rate = $this->rules->getOn('AMTC_STANDARD_RATE', $input->asOf);
        $floor = $this->rules->getOn('AMTC_STANDARD_INCOME_FLOOR', $input->asOf);
        $ruleRowIds[] = $rate->rowId;
        $ruleRowIds[] = $floor->rowId;

        $excess = $qualifyingMedical - $this->percentOf($taxable, $floor->basisPoints());

        return $this->percentOf(max(0, $excess), $rate->basisPoints());
    }

    /**
     * @param  list<string>  $ruleRowIds
     */
    private function meetsSecondaryAge(YearEndEstimateInput $input, array &$ruleRowIds): bool
    {
        $dob = $input->facts->dateOfBirth;
        if ($dob === null) {
            return false;
        }

        $threshold = $this->rules->getOn('PERSONAL_REBATE_SECONDARY_AGE', $input->asOf);
        $ruleRowIds[] = $threshold->rowId;

        return (int) $dob->diff($input->asOf)->y >= $threshold->countValue();
    }

    private function progressiveTax(RuleResolution $brackets, int $taxableCents): int
    {
        if ($taxableCents <= 0) {
            return 0;
        }

        $band = $brackets->matchingBracket($taxableCents);
        $taxableRands = intdiv($taxableCents, 100);
        $overFloor = $taxableRands - $band['from'];
        $taxRands = $band['base_amount'] + intdiv($overFloor * $band['rate'], 100);

        return $taxRands * 100;
    }

    private function percentOf(int $cents, int $basisPoints): int
    {
        return intdiv($cents * $basisPoints, Interest::RATE_DENOMINATOR);
    }

    private function zarStringToCents(string $decimal): int
    {
        return Money::toCents($decimal);
    }
}
