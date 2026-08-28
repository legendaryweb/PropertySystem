<?php

namespace App\Http\Requests\TaxLoan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaxLoanRequest extends FormRequest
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
            'lender_entity_id' => ['required', 'uuid', Rule::exists('tax_entities', 'id')],
            'borrower_entity_id' => [
                'required',
                'uuid',
                Rule::exists('tax_entities', 'id'),
                'different:lender_entity_id',
            ],
            'principal' => ['required', 'numeric', 'min:0'],
            'rate_bps' => ['required', 'integer', 'min:0'],
            'accrual_frequency' => ['required', Rule::in(['monthly', 'annual'])],
            'payment_frequency' => ['required', Rule::in(['monthly', 'annual', 'none'])],
            'interest_paid_cents' => ['sometimes', 'integer', 'min:0'],
            'interest_unpaid_cents' => ['sometimes', 'integer', 'min:0'],
            // No default — capitalisation is a per-agreement fact (K §11.2).
            'capitalises_interest' => ['required', 'boolean'],
            'start_date' => ['required', 'date'],
            'maturity' => ['nullable', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
