<?php

namespace App\Http\Requests\TaxProfile;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaxProfileRequest extends FormRequest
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
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'is_open' => ['sometimes', 'boolean'],
        ];
    }
}
