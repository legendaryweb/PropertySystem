<?php

namespace App\Http\Requests\TaxLineItem;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaxLineItemRequest extends FormRequest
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
            'code' => ['sometimes', 'string', 'max:64'],
            'amount_cents' => ['sometimes', 'integer'],
            'occurred_on' => ['sometimes', 'date'],
            'supplier' => ['sometimes', 'nullable', 'string', 'max:255'],
            'property_label' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
