<?php

namespace App\Http\Requests\Calculation;

use Illuminate\Foundation\Http\FormRequest;

class RunFinancialCalculationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'monthly_rent' => ['required', 'numeric', 'min:0'],
            'deposit' => ['required', 'numeric', 'min:0'],
            'bond_rate_annual' => ['required', 'numeric', 'min:0'],
            'bond_term_years' => ['required', 'integer', 'min:1'],
            'monthly_levies' => ['nullable', 'numeric', 'min:0'],
            'monthly_rates' => ['nullable', 'numeric', 'min:0'],
            'monthly_insurance' => ['required', 'numeric', 'min:0'],
            'vacancy_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'maintenance_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'management_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'entity_type' => ['nullable', 'string'],
            'discount_rate' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
