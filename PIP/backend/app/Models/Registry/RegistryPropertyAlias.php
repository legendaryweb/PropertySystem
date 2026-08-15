<?php

namespace App\Models\Registry;

use Illuminate\Database\Eloquent\Model;

/**
 * One resolution claim against a registry property (deliverable E §3.2).
 *
 * Append-only audit trail: every `resolve` records what the caller claimed and
 * how confidently it matched. `(source, source_ref)` is unique so a given
 * external identifier always maps back to the same uid.
 */
class RegistryPropertyAlias extends Model
{
    protected $table = 'registry.property_aliases';

    const UPDATED_AT = null;

    protected $fillable = [
        'uid',
        'source',
        'source_ref',
        'claimed_identity',
        'confidence',
        'resolved_by',
    ];

    protected function casts(): array
    {
        return [
            'claimed_identity' => 'array',
            'confidence' => 'decimal:4',
        ];
    }
}
