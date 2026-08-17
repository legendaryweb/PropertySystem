<?php

namespace App\Http\Requests\Complex;

use Illuminate\Foundation\Http\FormRequest;

class UpdateComplexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'suburb_id' => ['nullable', 'exists:suburbs,id'],
            'developer_id' => ['nullable', 'exists:developers,id'],
            'managing_agent_id' => ['nullable', 'exists:managing_agents,id'],
            'body_corporate_id' => ['nullable', 'exists:body_corporates,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'construction_year' => ['nullable', 'integer', 'min:1800', 'max:2100'],
            'unit_count' => ['nullable', 'integer', 'min:0'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
