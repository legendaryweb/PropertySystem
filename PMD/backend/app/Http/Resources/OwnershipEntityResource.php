<?php

namespace App\Http\Resources;

use App\Models\EntityGrant;
use App\Models\OwnershipEntity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OwnershipEntity */
class OwnershipEntityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'legal_name' => $this->legal_name,
            'registration_number' => $this->registration_number,
            'tax_number' => $this->tax_number,
            'tax_entity_id' => $this->tax_entity_id,
            'tax_profile_id' => $this->tax_profile_id,
            'financial_year_start_month' => (int) $this->financial_year_start_month,
            'grant_level' => $request->user() ? $this->grantLevelFor($request->user())?->value : null,
            'grants' => $this->whenLoaded('grants', fn () => $this->grants->map(function (EntityGrant $grant): array {
                $user = $grant->relationLoaded('user') ? $grant->user : null;

                return [
                    'user_id' => $grant->user_id,
                    'email' => $user instanceof User ? $user->email : null,
                    'name' => $user instanceof User ? $user->name : null,
                    'grant_level' => $grant->grant_level,
                ];
            })->values()->all()),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
