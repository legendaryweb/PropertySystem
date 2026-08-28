<?php

namespace App\Http\Requests\TaxLoan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaxLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Identity and original principal are immutable — balance changes are
     * append-only movements, not edits (K §11.1). Operational terms may be
     * corrected.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rate_bps' => ['sometimes', 'integer', 'min:0'],
            'accrual_frequency' => ['sometimes', Rule::in(['monthly', 'annual'])],
            'payment_frequency' => ['sometimes', Rule::in(['monthly', 'annual', 'none'])],
            'interest_paid_cents' => ['sometimes', 'integer', 'min:0'],
            'interest_unpaid_cents' => ['sometimes', 'integer', 'min:0'],
            'capitalises_interest' => ['sometimes', 'boolean'],
            'maturity' => ['sometimes', 'nullable', 'date', 'after_or_equal:start_date'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
