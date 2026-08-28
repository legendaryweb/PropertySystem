<?php

namespace App\Models;

use Database\Factories\TaxLoanFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A loan between two tax entities (K §11). The lender and borrower are tax
 * entities, matching the seed "Darren → Buckley Dynasty Investments".
 *
 * @property string $lender_entity_id
 * @property string $borrower_entity_id
 * @property string $principal
 * @property int $rate_bps
 * @property string $accrual_frequency
 * @property string $payment_frequency
 * @property int $interest_paid_cents
 * @property int $interest_unpaid_cents
 * @property bool $capitalises_interest
 * @property Carbon $start_date
 * @property Carbon|null $maturity
 * @property int|null $created_by
 */
class TaxLoan extends Model
{
    /** @use HasFactory<TaxLoanFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'lender_entity_id',
        'borrower_entity_id',
        'principal',
        'rate_bps',
        'accrual_frequency',
        'payment_frequency',
        'interest_paid_cents',
        'interest_unpaid_cents',
        'capitalises_interest',
        'start_date',
        'maturity',
        'notes',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'principal' => 'decimal:2',
            'rate_bps' => 'integer',
            'interest_paid_cents' => 'integer',
            'interest_unpaid_cents' => 'integer',
            'capitalises_interest' => 'boolean',
            'start_date' => 'date',
            'maturity' => 'date',
        ];
    }

    /**
     * @return BelongsTo<TaxEntity, $this>
     */
    public function lender(): BelongsTo
    {
        return $this->belongsTo(TaxEntity::class, 'lender_entity_id');
    }

    /**
     * @return BelongsTo<TaxEntity, $this>
     */
    public function borrower(): BelongsTo
    {
        return $this->belongsTo(TaxEntity::class, 'borrower_entity_id');
    }

    /**
     * @return HasMany<TaxLoanMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(TaxLoanMovement::class, 'loan_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * A loan is visible to anyone holding a grant on a profile of either the
     * lender or the borrower entity (K §3.1 — tax data is not shared
     * intelligence). Grant-based visibility is the single mechanism.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user): void {
            $q->whereHas('lender', fn (Builder $l) => $this->grantedProfiles($l, $user))
                ->orWhereHas('borrower', fn (Builder $b) => $this->grantedProfiles($b, $user));
        });
    }

    private function grantedProfiles(Builder $entityQuery, User $user): void
    {
        $entityQuery->whereHas('profiles', fn (Builder $p) => $p
            ->whereHas('grants', fn (Builder $g) => $g->where('user_id', $user->id)));
    }
}
