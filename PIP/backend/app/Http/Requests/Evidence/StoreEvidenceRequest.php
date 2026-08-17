<?php

namespace App\Http\Requests\Evidence;

use App\Domain\Knowledge\SourceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEvidenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'source' => ['required', 'string', 'max:500'],
            'source_type' => ['required', Rule::enum(SourceType::class)],
            'document_id' => ['nullable', 'integer', 'exists:documents,id'],
            'url' => ['nullable', 'url', 'max:2048'],
            'captured_date' => ['nullable', 'date'],
            'verified_date' => ['nullable', 'date'],
            'confidence' => ['nullable', 'numeric', 'between:0,1'],
            'verified' => ['nullable', 'boolean'],
            'checksum' => ['nullable', 'string', 'max:64'],
            'entity_type' => ['required', 'string', 'max:100'],
            'entity_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
