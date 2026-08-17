<?php

namespace App\Http\Requests\TaxEntityRelationship;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaxEntityRelationshipRequest extends FormRequest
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
            'target_entity_id' => ['required', 'uuid', Rule::exists('tax_entities', 'id')],
            'type' => ['required', 'string', Rule::in(['shareholding', 'beneficiary', 'founder'])],
            'share_count' => ['nullable', 'integer', 'min:1'],
            'share_class' => ['nullable', 'string', 'max:64'],
        ];
    }
}
