<?php

namespace App\Http\Requests\Calculation;

use Illuminate\Foundation\Http\FormRequest;

class RunRiskCalculationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['category_scores' => ['nullable', 'array'], 'category_scores.*' => ['numeric', 'min:0', 'max:100'], 'confidence' => ['nullable', 'numeric', 'between:0,1']];
    }
}
