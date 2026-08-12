<?php

namespace App\Models;

use App\Domain\Deal\DealStage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deal extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'property_id',
        'stage',
        'investment_score',
        'risk_score',
        'composite_rank',
        'notified',
        'notified_at',
        'dismissed_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'stage' => DealStage::class,
            'investment_score' => 'decimal:4',
            'risk_score' => 'decimal:4',
            'composite_rank' => 'decimal:4',
            'notified' => 'boolean',
            'notified_at' => 'datetime',
            'dismissed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
