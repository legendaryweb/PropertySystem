<?php

namespace App\Http\Requests\BodyCorporate;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBodyCorporateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['name' => ['sometimes', 'string', 'max:255'], 'registration_number' => ['nullable', 'string', 'max:100'], 'metadata' => ['nullable', 'array']];
    }
}
