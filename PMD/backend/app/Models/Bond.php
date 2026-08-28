<?php

namespace App\Models;

use Database\Factories\BondFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $first_payment_on
 * @property Carbon|null $maturity_on
 */
class Bond extends Model
{
    /** @use HasFactory<BondFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'property_id',
        'bank',
        'account_number',
        'original_principal_cents',
        'original_term_months',
        'payment_day',
        'scheduled_repayment_cents',
        'first_payment_on',
        'maturity_on',
        'rate_type',
    ];

    protected function casts(): array
    {
        return [
            'original_principal_cents' => 'integer',
            'original_term_months' => 'integer',
            'payment_day' => 'integer',
            'scheduled_repayment_cents' => 'integer',
            'first_payment_on' => 'date',
            'maturity_on' => 'date',
        ];
    }

    /**
     * @return HasMany<BondRateChange, $this>
     */
    public function rateChanges(): HasMany
    {
        return $this->hasMany(BondRateChange::class)->orderBy('effective_on');
    }

    /**
     * @return HasMany<BondMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(BondMovement::class)->orderBy('occurred_on');
    }

    /**
     * @return HasMany<BondStatement, $this>
     */
    public function statements(): HasMany
    {
        return $this->hasMany(BondStatement::class)->orderBy('statement_on');
    }

    /**
     * @return HasMany<BondReconciliationItem, $this>
     */
    public function reconciliationItems(): HasMany
    {
        return $this->hasMany(BondReconciliationItem::class);
    }
}
