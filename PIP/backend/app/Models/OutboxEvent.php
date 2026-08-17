<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A single append-only outbox event (deliverable D §10.1).
 *
 * The row records *that* an entity changed, plus the entity's material checksum,
 * never the payload itself. Consumers treat it as a signal to re-read the source,
 * so replaying an old cursor is always safe.
 */
class OutboxEvent extends Model
{
    public const CHANGE_CREATED = 'created';

    public const CHANGE_UPDATED = 'updated';

    public const CHANGE_DELETED = 'deleted';

    /**
     * Append-only: there is no update or delete path, so the Eloquent timestamps
     * are not used. `occurred_at` is the event's own clock.
     *
     * @var bool
     */
    public $timestamps = false;

    protected $fillable = [
        'entity',
        'entity_id',
        'entity_uid',
        'change',
        'checksum',
        'occurred_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entity_id' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }
}
