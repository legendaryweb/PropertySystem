<?php

namespace App\Models;

use App\Domain\Assumptions\AssumptionKey;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property AssumptionKey $key
 * @property Carbon $effective_from
 * @property Carbon|null $effective_until
 */
class Assumption extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'assumption_set_id',
        'key',
        'value',
        'effective_from',
        'effective_until',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'effective_from' => 'date',
            'effective_until' => 'date',
            'key' => AssumptionKey::class,
        ];
    }
}
