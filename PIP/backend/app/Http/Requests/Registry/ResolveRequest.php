<?php

namespace App\Http\Requests\Registry;

use Illuminate\Foundation\Http\FormRequest;

/**
 * `POST /registry/resolve` — identity claims for property resolution
 * (deliverable E §3.3). All identity fields are optional, but at least one must
 * be present so the registry never mints an anonymous property.
 */
class ResolveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'source' => ['nullable', 'string', 'max:255'],
            'source_ref' => ['nullable', 'string', 'max:255'],
            'proposed_uid' => ['nullable', 'uuid'],
            'erf_number' => ['nullable', 'string', 'max:100'],
            'scheme_name' => ['nullable', 'string', 'max:255'],
            'scheme_number' => ['nullable', 'string', 'max:100'],
            'unit_number' => ['nullable', 'string', 'max:50'],
            'title_deed_number' => ['nullable', 'string', 'max:100'],
            'municipality' => ['nullable', 'string', 'max:255'],
            'suburb' => ['nullable', 'string', 'max:255'],
            'address' => [
                'nullable',
                'string',
                'max:1000',
                'required_without_all:source,erf_number,scheme_name,scheme_number,unit_number,title_deed_number,municipality,suburb',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function claims(): array
    {
        return $this->only([
            'source',
            'source_ref',
            'proposed_uid',
            'erf_number',
            'scheme_name',
            'scheme_number',
            'unit_number',
            'title_deed_number',
            'municipality',
            'suburb',
            'address',
        ]);
    }
}
