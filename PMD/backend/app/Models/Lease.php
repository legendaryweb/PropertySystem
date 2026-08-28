<?php

namespace App\Models;

use Database\Factories\LeaseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 */
class Lease extends Model
{
    /** @use HasFactory<LeaseFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'property_id',
        'tenant_id',
        'contractual_rent_cents',
        'escalation_bps',
        'escalation_month',
        'starts_on',
        'ends_on',
        'deposit_cents',
    ];

    protected function casts(): array
    {
        return [
            'contractual_rent_cents' => 'integer',
            'escalation_bps' => 'integer',
            'deposit_cents' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return HasMany<RentalReceipt, $this>
     */
    public function receipts(): HasMany
    {
        return $this->hasMany(RentalReceipt::class);
    }

    /**
     * @return HasMany<RentalInvoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(RentalInvoice::class);
    }

    /**
     * @return HasMany<LeaseEscalation, $this>
     */
    public function escalations(): HasMany
    {
        return $this->hasMany(LeaseEscalation::class);
    }
}
