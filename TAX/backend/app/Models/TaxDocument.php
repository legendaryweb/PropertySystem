<?php

namespace App\Models;

use App\Domain\Tax\SlipKind;
use App\Domain\Tax\SlipReviewStatus;
use Database\Factories\TaxDocumentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property SlipKind $kind
 * @property SlipReviewStatus $review_status
 * @property array<int, string>|null $gaps
 * @property Carbon|null $occurred_on
 */
class TaxDocument extends Model
{
    /** @use HasFactory<TaxDocumentFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'tax_profile_id',
        'original_filename',
        'mime',
        'byte_size',
        'checksum_sha256',
        'storage_path',
        'kind',
        'supplier',
        'occurred_on',
        'property_label',
        'review_status',
        'printed_total_cents',
        'gaps',
        'ocr_text',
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
            'byte_size' => 'integer',
            'kind' => SlipKind::class,
            'review_status' => SlipReviewStatus::class,
            'occurred_on' => 'date',
            'printed_total_cents' => 'integer',
            'gaps' => 'array',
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
     * @return HasMany<TaxLineItem, $this>
     */
    public function lineItems(): HasMany
    {
        return $this->hasMany(TaxLineItem::class, 'tax_document_id');
    }

    /**
     * @return HasMany<TaxSlipItem, $this>
     */
    public function slipItems(): HasMany
    {
        return $this->hasMany(TaxSlipItem::class, 'tax_document_id')->orderBy('sort_order');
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

    public function calculatedTotalCents(): int
    {
        return (int) $this->slipItems->sum(fn (TaxSlipItem $item): int => (int) $item->line_total_cents);
    }
}
