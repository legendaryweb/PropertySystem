<?php

namespace App\Models;

use Database\Factories\EntityGrantFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EntityGrant extends Model
{
    /** @use HasFactory<EntityGrantFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'user_id',
        'grant_level',
    ];

    public function entity(): BelongsTo
    {
        return $this->belongsTo(OwnershipEntity::class, 'ownership_entity_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
