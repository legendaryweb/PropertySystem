<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Warning extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'property_id',
        'code',
        'value_label',
        'wording',
        'actual_cents',
        'threshold_cents',
        'period_on',
    ];

    protected function casts(): array
    {
        return [
            'actual_cents' => 'integer',
            'threshold_cents' => 'integer',
            'period_on' => 'date',
        ];
    }
}
