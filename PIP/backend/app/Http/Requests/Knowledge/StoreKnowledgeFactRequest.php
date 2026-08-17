<?php

namespace App\Http\Requests\Knowledge;

use App\Domain\Knowledge\VerificationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKnowledgeFactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'entity_type' => ['required', 'string', 'max:100'],
            'entity_id' => ['required', 'integer', 'min:1'],
            'fact_key' => ['required', 'string', 'max:255'],
            'fact_value' => ['required', 'array'],
            'evidence_ids' => ['required', 'array', 'min:1'],
            'evidence_ids.*' => ['integer', 'exists:evidence,id'],
            'confidence' => ['nullable', 'numeric', 'between:0,1'],
            'verification_status' => ['nullable', Rule::enum(VerificationStatus::class)],
        ];
    }
}
