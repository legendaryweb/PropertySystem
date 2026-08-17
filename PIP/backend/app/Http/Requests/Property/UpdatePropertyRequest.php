<?php

namespace App\Http\Requests\Property;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'complex_id' => ['nullable', 'exists:complexes,id'],
            'suburb_id' => ['nullable', 'exists:suburbs,id'],
            'estate_agent_id' => ['nullable', 'exists:estate_agents,id'],
            'address' => ['sometimes', 'string', 'max:500'],
            'erf_number' => ['nullable', 'string', 'max:100'],
            'scheme_name' => ['nullable', 'string', 'max:255'],
            'scheme_number' => ['nullable', 'string', 'max:100'],
            'unit_number' => ['nullable', 'string', 'max:50'],
            'title_deed_number' => ['nullable', 'string', 'max:100'],
            'external_source' => ['nullable', 'string', 'max:100'],
            'external_id' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'bedrooms' => ['nullable', 'integer', 'min:0'],
            'bathrooms' => ['nullable', 'integer', 'min:0'],
            'listing_price' => ['nullable', 'numeric', 'min:0'],
            'monthly_levies' => ['nullable', 'numeric', 'min:0'],
            'monthly_rates' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
