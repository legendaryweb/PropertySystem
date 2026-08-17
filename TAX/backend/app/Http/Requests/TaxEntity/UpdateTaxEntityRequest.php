<?php

namespace App\Http\Requests\TaxEntity;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaxEntityRequest extends FormRequest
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
            'type' => ['sometimes', 'string', Rule::in(['personal', 'business', 'trust'])],
            'name' => ['sometimes', 'string', 'max:255'],
            'tax_reference_number' => ['nullable', 'string', 'max:64'],
            'tax_residency' => ['nullable', 'string', 'max:64'],
        ];
    }
}
