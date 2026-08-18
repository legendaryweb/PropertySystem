<?php

namespace App\Contracts;

use App\Domain\Financial\FinancialInputs;
use App\Domain\Financial\FinancialResult;

interface FinancialCalculatorInterface
{
    public function calculate(FinancialInputs $inputs): FinancialResult;

    /**
     * @param  array<string, FinancialInputs>  $scenarios
     * @return array<string, array<string, float|int|null>>
     */
    public function calculateScenarios(array $scenarios): array;
}
