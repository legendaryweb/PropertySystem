<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EstateAgentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'agency' => $this->agency, 'contact_email' => $this->contact_email, 'contact_phone' => $this->contact_phone, 'metadata' => $this->metadata, 'created_at' => $this->created_at, 'updated_at' => $this->updated_at];
    }
}
