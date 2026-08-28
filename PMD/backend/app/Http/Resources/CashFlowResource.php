<?php

namespace App\Http\Resources;

use App\Domain\CashFlow\PropertyCashFlow;
use App\Support\MoneyFormat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PropertyCashFlow */
class CashFlowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'gross_rental' => MoneyFormat::decimal($this->grossRentalCents),
            'other_income' => MoneyFormat::decimal($this->otherIncomeCents),
            'received_rental' => MoneyFormat::decimal($this->receivedRentalCents),
            'vacancy_adjusted_rental' => MoneyFormat::decimal($this->vacancyAdjustedRentalCents),
            'operating_expenses' => MoneyFormat::decimal($this->operatingExpensesCents),
            'net_operating_income' => MoneyFormat::decimal($this->netOperatingIncomeCents),
            'financing_cost' => MoneyFormat::decimal($this->financingCostCents),
            'profit_after_interest' => MoneyFormat::decimal($this->profitAfterInterestCents),
            'bond_capital' => MoneyFormat::decimal($this->bondCapitalCents),
            'total_bond_payment' => MoneyFormat::decimal($this->totalBondPaymentCents),
            'net_cash_flow' => MoneyFormat::decimal($this->netCashFlowCents),
            'debt_reduction' => MoneyFormat::decimal($this->debtReductionCents),
            'currency' => 'ZAR',
            'value_label' => $this->label->value,
        ];
    }
}
