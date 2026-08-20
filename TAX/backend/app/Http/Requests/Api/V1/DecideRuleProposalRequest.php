<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A human administrator's decision on a pending proposal. The decision is one
 * of APPROVE or REJECT — never a new status nomination from the client.
 */
class DecideRuleProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Admin gating happens at the route (admin middleware).
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['approve', 'reject'])],
        ];
    }
}
