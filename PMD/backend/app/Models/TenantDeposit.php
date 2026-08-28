<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class TenantDeposit extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'lease_id',
        'amount_cents',
        'held_on',
        'released_on',
        'accrued_interest_cents',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'accrued_interest_cents' => 'integer',
            'held_on' => 'date',
            'released_on' => 'date',
        ];
    }
}
