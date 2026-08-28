<?php

namespace App\Http\Requests\TaxDocument;

use App\Domain\Tax\SlipItemTreatment;
use App\Domain\Tax\SlipKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaxDocumentRequest extends FormRequest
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
            'kind' => ['sometimes', Rule::enum(SlipKind::class)],
            'supplier' => ['sometimes', 'nullable', 'string', 'max:255'],
            'occurred_on' => ['sometimes', 'nullable', 'date'],
            'property_label' => ['sometimes', 'nullable', 'string', 'max:255'],
            'items' => ['sometimes', 'array'],
            'items.*.description' => ['required_with:items', 'string', 'max:255'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.line_total_cents' => ['nullable', 'integer'],
            'items.*.catalogue_key' => ['nullable', 'string', 'max:64'],
            'items.*.treatment' => ['nullable', Rule::enum(SlipItemTreatment::class)],
            'items.*.taxable' => ['nullable', 'boolean'],
            'items.*.tax_line_code' => ['nullable', 'string', 'max:64'],
        ];
    }
}
