<?php

namespace App\Http\Requests\ProfileGrant;

use App\Domain\Auth\GrantLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGrantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'grant_level' => ['required', Rule::enum(GrantLevel::class)],
        ];
    }
}
