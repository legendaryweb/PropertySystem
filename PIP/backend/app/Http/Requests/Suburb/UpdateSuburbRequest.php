<?php

namespace App\Http\Requests\Suburb;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSuburbRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['municipality_id' => ['nullable', 'exists:municipalities,id'], 'name' => ['sometimes', 'string', 'max:255'], 'postal_code' => ['nullable', 'string', 'max:20'], 'metadata' => ['nullable', 'array']];
    }
}
