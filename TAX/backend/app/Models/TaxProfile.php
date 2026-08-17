<?php

namespace App\Models;

use App\Domain\Auth\GrantLevel;
use Database\Factories\TaxProfileFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $tax_entity_id
 * @property string $tax_year_id
 * @property Carbon|null $start_date
 * @property Carbon|null $end_date
 * @property bool $is_open
 */
class TaxProfile extends Model
{
    /** @use HasFactory<TaxProfileFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'tax_entity_id',
        'tax_year_id',
        'start_date',
        'end_date',
        'is_open',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_open' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<TaxEntity, $this>
     */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(TaxEntity::class, 'tax_entity_id');
    }

    /**
     * @return BelongsTo<TaxYear, $this>
     */
    public function taxYear(): BelongsTo
    {
        return $this->belongsTo(TaxYear::class);
    }

    /**
     * @return HasMany<ProfileGrant, $this>
     */
    public function grants(): HasMany
    {
        return $this->hasMany(ProfileGrant::class);
    }

    /**
     * The real period dates: a per-company override, else the tax year's dates
     * (K §14.4). Individuals and trusts use the tax year's default.
     */
    public function effectiveStartDate(): ?Carbon
    {
        $override = $this->getAttribute('start_date');

        return $override instanceof Carbon ? $override : $this->taxYear?->start_date;
    }

    public function effectiveEndDate(): ?Carbon
    {
        $override = $this->getAttribute('end_date');

        return $override instanceof Carbon ? $override : $this->taxYear?->end_date;
    }

    /**
     * The highest grant level the user holds on this profile, or null when
     * ungranted. Read via a fresh query so a just-revoked grant never answers
     * from a cached relation (K §3.3 assertion 2).
     */
    public function grantLevelFor(?User $user): ?GrantLevel
    {
        if ($user === null) {
            return null;
        }

        $level = $this->grants()
            ->where('user_id', $user->id)
            ->value('grant_level');

        // `value()` hydrates a model, so the cast yields a GrantLevel enum; the
        // string branch only covers a raw read if the cast is ever dropped.
        if ($level instanceof GrantLevel) {
            return $level;
        }

        return is_string($level) ? GrantLevel::tryFrom($level) : null;
    }

    /**
     * A profile appears in another user's list only through a grant (K §3.1).
     * Creator visibility is realised as an owner grant row written at creation,
     * so this is the single mechanism rather than a second clause a refactor
     * could drop (K §3.3).
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->whereHas('grants', fn (Builder $g) => $g->where('user_id', $user->id));
    }
}
