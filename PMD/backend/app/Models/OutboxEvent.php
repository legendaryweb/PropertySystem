<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property Carbon $occurred_at
 */
class OutboxEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'entity',
        'entity_id',
        'entity_uid',
        'change',
        'checksum',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }
}
