<?php

namespace App\Models;

use App\Domain\Strategy\StrategyRuleKey;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property StrategyRuleKey $key
 * @property Carbon $effective_from
 * @property Carbon|null $effective_until
 */
class StrategyRule extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'key',
        'threshold',
        'watch_band',
        'effective_from',
        'effective_until',
    ];

    protected function casts(): array
    {
        return [
            'key' => StrategyRuleKey::class,
            'threshold' => 'integer',
            'watch_band' => 'integer',
            'effective_from' => 'date',
            'effective_until' => 'date',
        ];
    }
}
