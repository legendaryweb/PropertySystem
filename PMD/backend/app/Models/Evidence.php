<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evidence extends Model
{
    use HasUuids;

    protected $table = 'evidence';

    protected $fillable = [
        'ownership_entity_id',
        'document_id',
        'entity',
        'entity_id',
        'role',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
