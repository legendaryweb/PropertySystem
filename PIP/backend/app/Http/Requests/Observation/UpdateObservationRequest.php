<?php

namespace App\Http\Requests\Observation;

use App\Domain\Knowledge\ObservationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateObservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['sometimes', Rule::enum(ObservationType::class)],
            'content' => ['sometimes', 'string'],
            'entity_type' => ['sometimes', 'string', 'max:100'],
            'entity_id' => ['sometimes', 'integer', 'min:1'],
            'observed_at' => ['nullable', 'date'],
        ];
    }
}
