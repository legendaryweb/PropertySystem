<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $effective_on
 */
class LeaseEscalation extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'lease_id',
        'effective_on',
        'new_rent_cents',
    ];

    protected function casts(): array
    {
        return [
            'new_rent_cents' => 'integer',
            'effective_on' => 'date',
        ];
    }
}
