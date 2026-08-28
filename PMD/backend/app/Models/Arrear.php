<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Arrear extends Model
{
    use HasUuids;

    protected $table = 'arrears';

    protected $fillable = [
        'ownership_entity_id',
        'lease_id',
        'period_on',
        'contractual_cents',
        'received_cents',
        'amount_cents',
        'written_off_cents',
    ];

    protected function casts(): array
    {
        return [
            'period_on' => 'date',
            'contractual_cents' => 'integer',
            'received_cents' => 'integer',
            'amount_cents' => 'integer',
            'written_off_cents' => 'integer',
        ];
    }
}
