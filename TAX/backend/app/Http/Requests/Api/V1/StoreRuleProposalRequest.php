<?php

namespace App\Http\Requests\Api\V1;

use App\Domain\TaxRules\RuleUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates a new rule proposal (K §13.2). A proposal is always created in
 * PENDING_REVIEW; the client cannot nominate a status, let alone ACTIVE.
 */
class StoreRuleProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Ability scoping happens at the route (abilities:tax:rules:propose).
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rule_id' => ['required', 'string', 'max:255'],
            'tax_type' => ['required', 'string', 'max:255'],
            'rule_name' => ['required', 'string', 'max:255'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after:effective_from'],
            'tax_year' => ['nullable', 'string', 'max:16'],
            'value' => ['nullable', 'string', 'max:255'],
            'unit' => ['required', Rule::enum(RuleUnit::class)],
            'calculation_method' => ['nullable', 'string', 'max:255'],
            'source_url' => ['required', 'string', 'max:2048', 'url'],
            'source_document' => ['nullable', 'string', 'max:255'],
            'source_date' => ['nullable', 'date'],
            'confidence' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string'],
            'supersedes_rule_id' => ['nullable', 'uuid'],
        ];
    }

    /**
     * Only primary SARS sources may be ingested by the proposal workflow
     * (K §13.2). Non-SARS URLs are rejected here, at validation, before any
     * row is written.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $url = $this->input('source_url');

                if (! is_string($url) || $url === '') {
                    return;
                }

                $host = strtolower((string) parse_url($url, PHP_URL_HOST));

                $isSars = $host === 'sars.gov.za' || str_ends_with($host, '.sars.gov.za');

                if (! $isSars) {
                    $validator->errors()->add(
                        'source_url',
                        'The source_url must point to a primary SARS source (sars.gov.za).'
                    );
                }
            },
        ];
    }
}
