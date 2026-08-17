<?php

namespace App\Http\Requests\Ingest;

use Illuminate\Foundation\Http\FormRequest;

class IngestDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'in:manual_note,property_listing,pdf,document'],
            'entity_type' => ['nullable', 'string', 'max:100'],
            'entity_id' => ['nullable', 'integer', 'min:1'],
            'content' => ['nullable', 'string'],
            'address' => ['nullable', 'string', 'max:500'],
            'erf_number' => ['nullable', 'string', 'max:100'],
            'scheme_name' => ['nullable', 'string', 'max:255'],
            'scheme_number' => ['nullable', 'string', 'max:100'],
            'unit_number' => ['nullable', 'string', 'max:50'],
            'title_deed_number' => ['nullable', 'string', 'max:100'],
            'external_source' => ['nullable', 'string', 'max:100', 'required_with:external_id'],
            'external_id' => ['nullable', 'string', 'max:255', 'required_with:external_source'],
            'description' => ['nullable', 'string'],
            'listing_price' => ['nullable', 'numeric'],
            'file' => ['nullable', 'file', 'max:20480'],
            'document_type' => ['nullable', 'string'],
            'source' => ['nullable', 'string'],
            'url' => ['nullable', 'url'],
            'observed_at' => ['nullable', 'date'],
            'complex_id' => ['nullable', 'exists:complexes,id'],
            'suburb_id' => ['nullable', 'exists:suburbs,id'],
            'estate_agent_id' => ['nullable', 'exists:estate_agents,id'],
            'metadata' => ['nullable', 'array'],
        ];
    }

    public function payload(): array
    {
        return $this->except(['type']);
    }
}
