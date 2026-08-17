<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BodyCorporateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'registration_number' => $this->registration_number, 'metadata' => $this->metadata, 'created_at' => $this->created_at, 'updated_at' => $this->updated_at];
    }
}
