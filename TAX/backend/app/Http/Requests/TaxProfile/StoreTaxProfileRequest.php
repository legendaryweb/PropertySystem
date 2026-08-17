<?php

namespace App\Http\Requests\TaxProfile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaxProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tax_entity_id' => ['required', 'uuid', Rule::exists('tax_entities', 'id')],
            'tax_year_id' => [
                'required',
                'uuid',
                Rule::exists('tax_years', 'id'),
                Rule::unique('tax_profiles', 'tax_year_id')->where('tax_entity_id', $this->input('tax_entity_id')),
            ],
            // Per-company override; null inherits the tax year's dates (K §14.4).
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'is_open' => ['sometimes', 'boolean'],
        ];
    }
}
