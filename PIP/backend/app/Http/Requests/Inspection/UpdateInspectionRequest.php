<?php

namespace App\Http\Requests\Inspection;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['property_id' => ['sometimes', 'exists:properties,id'], 'type' => ['nullable', 'string', 'max:100'], 'findings' => ['nullable', 'string'], 'inspected_at' => ['sometimes', 'date'], 'metadata' => ['nullable', 'array']];
    }
}
