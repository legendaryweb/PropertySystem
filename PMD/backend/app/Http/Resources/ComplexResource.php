<?php

namespace App\Http\Resources;

use App\Models\AgmRecord;
use App\Models\BodyCorporate;
use App\Models\Complex;
use App\Support\Dates;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Complex */
class ComplexResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ownership_entity_id' => $this->ownership_entity_id,
            'name' => $this->name,
            'suburb' => $this->suburb,
            'body_corporates' => $this->whenLoaded('bodyCorporates', fn () => $this->bodyCorporates->map(fn (BodyCorporate $row) => [
                'id' => $row->id,
                'name' => $row->name,
                'managing_agent' => $row->managing_agent,
            ])->values()->all()),
            'agm_records' => $this->whenLoaded('agmRecords', fn () => $this->agmRecords->map(fn (AgmRecord $row) => [
                'id' => $row->id,
                'held_on' => Dates::iso($row->held_on),
                'resolution' => $row->resolution,
            ])->values()->all()),
        ];
    }
}
