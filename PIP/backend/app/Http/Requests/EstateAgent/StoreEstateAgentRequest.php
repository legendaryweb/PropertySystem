<?php

namespace App\Http\Requests\EstateAgent;

use Illuminate\Foundation\Http\FormRequest;

class StoreEstateAgentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255'], 'agency' => ['nullable', 'string', 'max:255'], 'contact_email' => ['nullable', 'email'], 'contact_phone' => ['nullable', 'string', 'max:50'], 'metadata' => ['nullable', 'array']];
    }
}
