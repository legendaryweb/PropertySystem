<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScenarioResult extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'scenario_id',
        'base',
        'modified',
        'value_label',
    ];

    protected function casts(): array
    {
        return [
            'base' => 'array',
            'modified' => 'array',
        ];
    }

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(Scenario::class);
    }
}
