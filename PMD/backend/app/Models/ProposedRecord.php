<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property array<string, mixed> $payload
 */
class ProposedRecord extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'property_id',
        'entity',
        'payload',
        'status',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }
}
