<?php

namespace App\Models;

use App\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingPricePoint extends Model
{
    use AppendOnly, HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'property_id',
        'user_id',
        'amount',
        'currency',
        'observed_at',
        'source',
        'evidence_id',
        'previous_amount',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'previous_amount' => 'decimal:2',
            'observed_at' => 'datetime',
            'created_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function evidence(): BelongsTo
    {
        return $this->belongsTo(Evidence::class);
    }
}
