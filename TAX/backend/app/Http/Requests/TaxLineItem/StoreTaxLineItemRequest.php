<?php

namespace App\Http\Requests\TaxLineItem;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaxLineItemRequest extends FormRequest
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
            'tax_profile_id' => ['required', 'uuid', 'exists:tax_profiles,id'],
            'tax_document_id' => ['nullable', 'uuid', 'exists:tax_documents,id'],
            'code' => ['required', 'string', 'max:64'],
            'amount_cents' => ['required', 'integer'],
            'occurred_on' => ['required', 'date'],
            'supplier' => ['nullable', 'string', 'max:255'],
            'property_label' => ['nullable', 'string', 'max:255'],
        ];
    }
}
