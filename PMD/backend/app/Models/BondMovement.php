<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $occurred_on
 */
class BondMovement extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'bond_id',
        'type',
        'amount_cents',
        'occurred_on',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'occurred_on' => 'date',
        ];
    }
}
