<?php

namespace App\Http\Resources;

use App\Models\ProfileGrant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProfileGrant */
class ProfileGrantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tax_profile_id' => $this->tax_profile_id,
            'user_id' => $this->user_id,
            'grant_level' => $this->grant_level->value,
            'user' => new UserResource($this->whenLoaded('user')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
