<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AcquisitionCapacityProjection extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'available_capital_cents',
        'required_capital_cents',
        'monthly_accumulation_cents',
        'protected_reserve_cents',
        'months_to_capacity',
        'assumption_ids',
        'wording',
        'value_label',
        'as_of',
    ];

    protected function casts(): array
    {
        return [
            'available_capital_cents' => 'integer',
            'required_capital_cents' => 'integer',
            'monthly_accumulation_cents' => 'integer',
            'protected_reserve_cents' => 'integer',
            'months_to_capacity' => 'integer',
            'assumption_ids' => 'array',
            'as_of' => 'date',
        ];
    }
}
