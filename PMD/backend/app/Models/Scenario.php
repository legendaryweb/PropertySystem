<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property list<array{family: string, field: string, delta_cents: int}> $modifications
 */
class Scenario extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'property_id',
        'name',
        'modifications',
    ];

    protected function casts(): array
    {
        return [
            'modifications' => 'array',
        ];
    }
}
