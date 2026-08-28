<?php

namespace App\Models;

use App\Domain\Reference\Checksum;
use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    /** @use HasFactory<PropertyFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'property_uid',
        'complex_id',
        'label',
        'erf_number',
        'scheme_name',
        'scheme_number',
        'unit_number',
        'title_deed_number',
        'ownership_share_bps',
    ];

    protected function casts(): array
    {
        return [
            'ownership_share_bps' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<OwnershipEntity, $this>
     */
    public function ownershipEntity(): BelongsTo
    {
        return $this->belongsTo(OwnershipEntity::class);
    }

    /**
     * @return HasMany<Purchase, $this>
     */
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    /**
     * @return HasMany<Bond, $this>
     */
    public function bonds(): HasMany
    {
        return $this->hasMany(Bond::class);
    }

    /**
     * @return HasMany<Expense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * @return HasMany<Lease, $this>
     */
    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }

    /**
     * @return HasMany<PropertyImprovement, $this>
     */
    public function improvements(): HasMany
    {
        return $this->hasMany(PropertyImprovement::class);
    }

    /**
     * @return HasMany<Valuation, $this>
     */
    public function valuations(): HasMany
    {
        return $this->hasMany(Valuation::class);
    }

    public function materialChecksum(): string
    {
        return Checksum::for([
            'property_uid' => $this->property_uid,
            'label' => $this->label,
            'erf_number' => $this->erf_number,
            'scheme_number' => $this->scheme_number,
            'unit_number' => $this->unit_number,
            'ownership_share_bps' => $this->ownership_share_bps,
        ]);
    }
}
