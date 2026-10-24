<?php

namespace App\Http\Requests\TaxEntity;

use App\Domain\Tax\MaritalStatus;
use App\Domain\Tax\MarriageType;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

trait ValidatesTaxEntityParticulars
{
    /**
     * @return array<string, mixed>
     */
    protected function particularsRules(bool $creating): array
    {
        $presence = $creating ? [] : ['sometimes'];

        return [
            'tax_reference_number' => [...$presence, 'nullable', 'string', 'max:64'],
            'tax_residency' => [...$presence, 'nullable', 'string', 'max:64'],
            'identity_number' => [...$presence, 'nullable', 'string', 'regex:/^\d{13}$/'],
            'date_of_birth' => [...$presence, 'nullable', 'date'],
            'has_disability' => [...$presence, 'boolean'],
            'medical_scheme_member_months' => [...$presence, 'integer', 'min:0', 'max:12'],
            'medical_scheme_dependants' => [...$presence, 'integer', 'min:0', 'max:20'],
            'marital_status' => [...$presence, 'nullable', Rule::enum(MaritalStatus::class)],
            'marriage_type' => [...$presence, 'nullable', Rule::enum(MarriageType::class)],
        ];
    }

    protected function prepareParticulars(): void
    {
        foreach (['identity_number', 'marital_status', 'marriage_type', 'tax_residency', 'date_of_birth', 'tax_reference_number'] as $field) {
            if ($this->has($field) && $this->input($field) === '') {
                $this->merge([$field => null]);
            }
        }

        if ($this->has('marital_status') && $this->input('marital_status') !== MaritalStatus::Married->value) {
            $this->merge(['marriage_type' => null]);
        }
    }

    protected function validateMarriageType(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            if ($this->input('marital_status') === MaritalStatus::Married->value
                && $this->input('marriage_type') === null) {
                $v->errors()->add('marriage_type', 'ITR12 requires the nature of marriage when marital status is married.');
            }
        });
    }
}
