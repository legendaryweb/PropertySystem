<?php

namespace App\Http\Requests\Calculation;

use Illuminate\Foundation\Http\FormRequest;

class RunInvestmentCalculationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'net_yield' => ['required', 'numeric'], 'gross_yield' => ['required', 'numeric'], 'monthly_cash_flow' => ['required', 'numeric'],
            'risk_score' => ['required', 'numeric', 'min:0', 'max:100'], 'location_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'growth_potential' => ['nullable', 'numeric', 'min:0', 'max:100'], 'liquidity_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'confidence' => ['nullable', 'numeric', 'between:0,1'],
        ];
    }
}
