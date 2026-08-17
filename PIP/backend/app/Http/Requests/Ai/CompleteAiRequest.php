<?php

namespace App\Http\Requests\Ai;

use Illuminate\Foundation\Http\FormRequest;

class CompleteAiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['task' => ['required', 'string', 'max:255'], 'data' => ['nullable', 'array'], 'facts' => ['nullable', 'array']];
    }
}
