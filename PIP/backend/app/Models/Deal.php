<?php

namespace App\Models;

use App\Domain\Reference\ChecksumSource;
use App\Domain\Deal\DealStage;
use App\Domain\Reference\ComputesChecksum;
use App\Domain\Reference\ReferenceEnvelope;
use App\Models\Concerns\RecordsOutboxEvents;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<string, mixed>|null $metadata
 */
class Deal extends Model implements ChecksumSource
{
    use ComputesChecksum, HasFactory, RecordsOutboxEvents;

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

    /**
     * Material fields for a cross-system reference checksum (deliverable E §4.1).
     * The scores and stage are what DS renders and PMD might reason over;
     * `notified`/`notified_at` and `metadata` are internal and excluded.
     *
     * @return array<string, mixed>
     */
    public function checksumFields(): array
    {
        return [
            'stage' => $this->stage?->value,
            'investment_score' => $this->investment_score,
            'risk_score' => $this->risk_score,
            'composite_rank' => $this->composite_rank,
            'dismissed_at' => $this->dismissed_at?->toIso8601String(),
        ];
    }

    protected function outboxEntity(): string
    {
        return 'deal';
    }

    protected function outboxEntityUid(): ?string
    {
        // A deal has no cross-system uid of its own; it anchors to the property.
        return null;
    }

    /**
     * A cross-system reference envelope for this deal (deliverable E §4). A deal
     * has no cross-system uid of its own; it anchors to the property's uid.
     *
     * @param  array<string, mixed>  $display
     */
    public function referenceEnvelope(DateTimeInterface $asOf, array $display = []): ReferenceEnvelope
    {
        return new ReferenceEnvelope(
            system: ReferenceEnvelope::SYSTEM_PIP,
            entity: 'deal',
            id: $this->id,
            checksum: $this->referenceChecksum(),
            asOf: $asOf->format('Y-m-d\TH:i:s\Z'),
            uid: null,
            propertyUid: $this->property?->property_uid,
            display: $display,
        );
    }
}
