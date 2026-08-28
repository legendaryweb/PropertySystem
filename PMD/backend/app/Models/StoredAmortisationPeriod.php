<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $period_start
 * @property Carbon $period_end
 */
class StoredAmortisationPeriod extends Model
{
    use HasUuids;

    protected $table = 'amortisation_periods';

    protected $fillable = [
        'ownership_entity_id',
        'bond_id',
        'period_start',
        'period_end',
        'opening_cents',
        'interest_cents',
        'scheduled_repayment_cents',
        'capital_cents',
        'additional_capital_cents',
        'advances_cents',
        'total_payment_cents',
        'closing_cents',
        'value_label',
        'rate_bps_closing',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'opening_cents' => 'integer',
            'interest_cents' => 'integer',
            'scheduled_repayment_cents' => 'integer',
            'capital_cents' => 'integer',
            'additional_capital_cents' => 'integer',
            'advances_cents' => 'integer',
            'total_payment_cents' => 'integer',
            'closing_cents' => 'integer',
            'rate_bps_closing' => 'integer',
        ];
    }

    public function bond(): BelongsTo
    {
        return $this->belongsTo(Bond::class);
    }
}
