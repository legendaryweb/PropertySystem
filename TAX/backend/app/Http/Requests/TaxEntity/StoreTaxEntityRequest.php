<?php

namespace App\Http\Requests\TaxEntity;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaxEntityRequest extends FormRequest
{
    use ValidatesTaxEntityParticulars;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareParticulars();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(['personal', 'business', 'trust'])],
            'name' => ['required', 'string', 'max:255'],
            ...$this->particularsRules(creating: true),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $this->validateMarriageType($validator);
    }
}
