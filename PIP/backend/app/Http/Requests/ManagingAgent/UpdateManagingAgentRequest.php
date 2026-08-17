<?php

namespace App\Http\Requests\ManagingAgent;

use Illuminate\Foundation\Http\FormRequest;

class UpdateManagingAgentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['name' => ['sometimes', 'string', 'max:255'], 'contact_email' => ['nullable', 'email'], 'contact_phone' => ['nullable', 'string', 'max:50'], 'metadata' => ['nullable', 'array']];
    }
}
