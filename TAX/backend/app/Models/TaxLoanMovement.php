<?php

namespace App\Models;

use App\Domain\Tax\LoanMovementType;
use Database\Factories\TaxLoanMovementFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One append-only advance or repayment on a loan (K §11.1). Movements are
 * never edited — a correction is a new, dated movement.
 *
 * @property string $loan_id
 * @property LoanMovementType $type
 * @property int $amount_cents
 * @property Carbon $occurred_on
 */
class TaxLoanMovement extends Model
{
    /** @use HasFactory<TaxLoanMovementFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'loan_id',
        'type',
        'amount_cents',
        'occurred_on',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => LoanMovementType::class,
            'amount_cents' => 'integer',
            'occurred_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<TaxLoan, $this>
     */
    public function loan(): BelongsTo
    {
        return $this->belongsTo(TaxLoan::class, 'loan_id');
    }
}
