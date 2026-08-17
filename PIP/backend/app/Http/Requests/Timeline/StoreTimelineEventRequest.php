<?php

namespace App\Http\Requests\Timeline;

use App\Domain\Knowledge\TimelineEventType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTimelineEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'entity_type' => ['required', 'string', 'max:100'],
            'entity_id' => ['required', 'integer', 'min:1'],
            'event_type' => ['required', Rule::enum(TimelineEventType::class)],
            'payload' => ['nullable', 'array'],
            'occurred_at' => ['nullable', 'date'],
        ];
    }
}
