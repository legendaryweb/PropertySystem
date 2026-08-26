<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $effective_on
 */
class BondRateChange extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'bond_id',
        'effective_on',
        'rate_bps',
    ];

    protected function casts(): array
    {
        return [
            'effective_on' => 'date',
            'rate_bps' => 'integer',
        ];
    }
}
