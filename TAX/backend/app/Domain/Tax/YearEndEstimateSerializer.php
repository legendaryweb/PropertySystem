<?php

namespace App\Domain\Tax;

final class YearEndEstimateSerializer
{
    /**
     * @return array<string, mixed>
     */
    public static function toArray(YearEndEstimate $estimate): array
    {
        return [
            'income_cents' => $estimate->incomeCents,
            'deduction_cents' => $estimate->deductionCents,
            'taxable_income_cents' => $estimate->taxableIncomeCents,
            'tax_before_credits_cents' => $estimate->taxBeforeCreditsCents,
            'rebate_cents' => $estimate->rebateCents,
            'msftc_cents' => $estimate->msftcCents,
            'amtc_cents' => $estimate->amtcCents,
            'tax_payable_cents' => $estimate->taxPayableCents,
            'value_label' => $estimate->label->value,
            'rule_row_ids' => $estimate->ruleRowIds,
            'wording' => $estimate->wording,
        ];
    }
}
