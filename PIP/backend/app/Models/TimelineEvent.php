<?php

namespace App\Models;

use App\Concerns\AppendOnly;
use App\Domain\Knowledge\TimelineEventType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimelineEvent extends Model
{
    use AppendOnly, HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'entity_type',
        'entity_id',
        'event_type',
        'payload',
        'occurred_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'event_type' => TimelineEventType::class,
            'payload' => 'array',
            'occurred_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
