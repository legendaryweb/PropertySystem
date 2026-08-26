<?php

namespace App\Models;

use App\Domain\Reference\Checksum;
use App\Support\Dates;
use Database\Factories\PurchaseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $purchased_on
 */
class Purchase extends Model
{
    /** @use HasFactory<PurchaseFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'property_id',
        'purchase_price_cents',
        'deposit_cents',
        'bond_funded_cents',
        'purchased_on',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price_cents' => 'integer',
            'deposit_cents' => 'integer',
            'bond_funded_cents' => 'integer',
            'purchased_on' => 'date',
        ];
    }

    /**
     * @return HasMany<AcquisitionCost, $this>
     */
    public function costs(): HasMany
    {
        return $this->hasMany(AcquisitionCost::class);
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function materialChecksum(): string
    {
        return Checksum::for([
            'purchase_price_cents' => $this->purchase_price_cents,
            'deposit_cents' => $this->deposit_cents,
            'bond_funded_cents' => $this->bond_funded_cents,
            'purchased_on' => Dates::iso($this->purchased_on),
        ]);
    }
}
