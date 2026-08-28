<?php

namespace App\Http\Requests\Api\V1;

use App\Domain\Tax\BorrowerType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The scenario calculator's inputs (K §10). Money is a decimal string + ZAR
 * (D §5.3), converted to integer cents by the controller with Money::toCents
 * so no float ever reaches the domain.
 */
class StoreScenarioCalculationRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authentication and the `tax:read` ability are enforced by the route.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'principal' => ['required', 'string', 'regex:/^\d+(\.\d{1,2})?$/'],
            'contractual_rate_bps' => ['required', 'integer', 'min:0'],
            'user_defined_rate_bps' => ['required', 'integer', 'min:0'],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after:from'],
            'as_of' => ['required', 'date'],
            'tax_year' => ['required', 'string', 'max:16'],
            'age_band' => ['required', Rule::in(['under_65', '65_and_over'])],
            'employment_income' => ['nullable', 'string', 'regex:/^\d+(\.\d{1,2})?$/'],
            'other_taxable_income' => ['nullable', 'string', 'regex:/^\d+(\.\d{1,2})?$/'],
            'donations_already_using_exemption' => ['nullable', 'string', 'regex:/^\d+(\.\d{1,2})?$/'],
            'connected_person' => ['nullable', 'boolean'],
            'borrower_type' => ['required', Rule::enum(BorrowerType::class)],
        ];
    }
}
