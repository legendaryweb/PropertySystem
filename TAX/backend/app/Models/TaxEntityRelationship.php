<?php

namespace App\Models;

use Database\Factories\TaxEntityRelationshipFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxEntityRelationship extends Model
{
    /** @use HasFactory<TaxEntityRelationshipFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'source_entity_id',
        'target_entity_id',
        'type',
        'share_count',
        'share_class',
    ];

    public function source(): BelongsTo
    {
        return $this->belongsTo(TaxEntity::class, 'source_entity_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(TaxEntity::class, 'target_entity_id');
    }
}
