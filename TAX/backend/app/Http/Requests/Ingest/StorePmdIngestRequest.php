<?php

namespace App\Http\Requests\Ingest;

use Illuminate\Foundation\Http\FormRequest;

class StorePmdIngestRequest extends FormRequest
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
            'system' => ['required', 'string', 'in:pmd'],
            'entity' => ['required', 'string', 'max:64'],
            'id' => ['required', 'string', 'max:64'],
            'checksum' => ['required', 'string', 'size:64'],
            'tax_profile_id' => ['required', 'uuid', 'exists:tax_profiles,id'],
            'code' => ['required_without:category', 'nullable', 'string', 'max:64'],
            'category' => ['required_without:code', 'nullable', 'string', 'max:64'],
            'amount_cents' => ['required', 'integer'],
            'occurred_on' => ['required', 'date'],
            'property_label' => ['nullable', 'string', 'max:255'],
        ];
    }
}
