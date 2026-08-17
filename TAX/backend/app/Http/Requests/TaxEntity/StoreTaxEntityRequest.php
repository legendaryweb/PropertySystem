<?php

namespace App\Http\Requests\TaxEntity;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaxEntityRequest extends FormRequest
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
            'type' => ['required', 'string', Rule::in(['personal', 'business', 'trust'])],
            'name' => ['required', 'string', 'max:255'],
            'tax_reference_number' => ['nullable', 'string', 'max:64'],
            'tax_residency' => ['nullable', 'string', 'max:64'],
        ];
    }
}
