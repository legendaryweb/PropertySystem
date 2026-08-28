<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Calculation extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'property_id',
        'engine',
        'engine_version',
        'inputs',
        'assumption_ids',
        'result',
        'as_of',
    ];

    protected function casts(): array
    {
        return [
            'inputs' => 'array',
            'assumption_ids' => 'array',
            'result' => 'array',
            'as_of' => 'datetime',
        ];
    }
}
