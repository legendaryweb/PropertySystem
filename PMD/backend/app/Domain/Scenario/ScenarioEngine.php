<?php

namespace App\Domain\Scenario;

use App\Domain\CashFlow\PropertyCashFlowEngine;
use App\Domain\Finance\ValueLabel;

final class ScenarioEngine
{
    public const VERSION = '1';

    public function __construct(private readonly PropertyCashFlowEngine $cashFlow = new PropertyCashFlowEngine) {}

    /**
     * @param  list<ScenarioModification>  $modifications
     */
    public function run(ScenarioInput $base, array $modifications, ?ScenarioInput $startingModified = null): ScenarioResult
    {
        $baseFlow = $this->cashFlow->compute(
            $base->contractualRentalCents,
            $base->otherIncomeCents,
            $base->vacancyCents,
            $base->unrecoverableArrearsCents,
            $base->operatingExpensesCents,
            $base->bondInterestCents,
            $base->bondCapitalCents,
            $base->additionalCapitalCents,
            $base->totalBondPaymentCents,
            ValueLabel::Actual,
        );

        $requiredCapitalCents = 0;
        $modified = $startingModified ?? $base;
        foreach ($modifications as $modification) {
            if ($modification->field === 'required_capital') {
                $requiredCapitalCents += $modification->deltaCents;

                continue;
            }
            $modified = $modified->apply($modification);
        }

        $modifiedFlow = $this->cashFlow->compute(
            $modified->contractualRentalCents,
            $modified->otherIncomeCents,
            $modified->vacancyCents,
            $modified->unrecoverableArrearsCents,
            $modified->operatingExpensesCents,
            $modified->bondInterestCents,
            $modified->bondCapitalCents,
            $modified->additionalCapitalCents,
            $modified->totalBondPaymentCents,
            ValueLabel::Projected,
        );

        return new ScenarioResult($baseFlow, $modifiedFlow, $modifications, $requiredCapitalCents);
    }
}
