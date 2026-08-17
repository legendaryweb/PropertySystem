<?php

namespace App\Http\Requests\Inspection;

use Illuminate\Foundation\Http\FormRequest;

class StoreInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['property_id' => ['required', 'exists:properties,id'], 'type' => ['nullable', 'string', 'max:100'], 'findings' => ['nullable', 'string'], 'inspected_at' => ['required', 'date'], 'metadata' => ['nullable', 'array']];
    }
}
