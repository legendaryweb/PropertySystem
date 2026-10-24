<?php

namespace App\Models;

use App\Domain\Tax\LineDirection;
use App\Domain\Tax\LineProvenance;
use App\Domain\Tax\LineStatus;
use Database\Factories\TaxLineItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property LineDirection $direction
 * @property LineStatus $status
 * @property LineProvenance $provenance
 * @property Carbon|null $occurred_on
 */
class TaxLineItem extends Model
{
    /** @use HasFactory<TaxLineItemFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'tax_profile_id',
        'tax_document_id',
        'code',
        'direction',
        'amount_cents',
        'occurred_on',
        'supplier',
        'property_label',
        'status',
        'provenance',
        'source_system',
        'source_entity',
        'source_id',
        'source_checksum',
        'review_reason',
        'created_by',
        'confirmed_by',
        'confirmed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => LineDirection::class,
            'status' => LineStatus::class,
            'provenance' => LineProvenance::class,
            'amount_cents' => 'integer',
            'occurred_on' => 'date',
            'confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<TaxProfile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(TaxProfile::class, 'tax_profile_id');
    }

    /**
     * @return BelongsTo<TaxDocument, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(TaxDocument::class, 'tax_document_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->whereIn(
            'tax_profile_id',
            TaxProfile::query()->visibleTo($user)->select('id'),
        );
    }
}
