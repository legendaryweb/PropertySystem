<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AcquisitionCost extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'purchase_id',
        'kind',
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
