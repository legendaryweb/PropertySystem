<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $period_on
 */
class RentalInvoice extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'lease_id',
        'period_on',
        'amount_cents',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'period_on' => 'date',
        ];
    }
}
