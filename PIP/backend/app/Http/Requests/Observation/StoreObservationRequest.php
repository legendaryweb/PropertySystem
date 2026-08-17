<?php

namespace App\Http\Requests\Observation;

use App\Domain\Knowledge\ObservationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreObservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ObservationType::class)],
            'content' => ['required', 'string'],
            'entity_type' => ['required', 'string', 'max:100'],
            'entity_id' => ['required', 'integer', 'min:1'],
            'observed_at' => ['nullable', 'date'],
        ];
    }
}
