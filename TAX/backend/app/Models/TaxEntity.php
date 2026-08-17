<?php

namespace App\Models;

use Database\Factories\TaxEntityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxEntity extends Model
{
    /** @use HasFactory<TaxEntityFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'type',
        'name',
        'tax_reference_number',
        'tax_residency',
        'created_by',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<TaxProfile, $this>
     */
    public function profiles(): HasMany
    {
        return $this->hasMany(TaxProfile::class, 'tax_entity_id');
    }

    /**
     * @return HasMany<TaxEntityRelationship, $this>
     */
    public function sourceRelationships(): HasMany
    {
        return $this->hasMany(TaxEntityRelationship::class, 'source_entity_id');
    }

    /**
     * @return HasMany<TaxEntityRelationship, $this>
     */
    public function targetRelationships(): HasMany
    {
        return $this->hasMany(TaxEntityRelationship::class, 'target_entity_id');
    }

    /**
     * An entity is visible to its creator or to anyone holding a grant on one
     * of its profiles (K §3.1 — tax data is not shared intelligence).
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user): void {
            $q->where('created_by', $user->id)
                ->orWhereHas('profiles', fn (Builder $p) => $p
                    ->whereHas('grants', fn (Builder $g) => $g->where('user_id', $user->id)));
        });
    }

    public function isCreator(User $user): bool
    {
        return $this->created_by === $user->id;
    }
}
