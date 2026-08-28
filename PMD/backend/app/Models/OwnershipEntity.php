<?php

namespace App\Models;

use App\Domain\Auth\GrantLevel;
use Database\Factories\OwnershipEntityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OwnershipEntity extends Model
{
    /** @use HasFactory<OwnershipEntityFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'kind',
        'legal_name',
        'registration_number',
        'tax_number',
        'tax_entity_id',
        'tax_profile_id',
        'created_by',
        'financial_year_start_month',
    ];

    /**
     * @return HasMany<EntityGrant, $this>
     */
    public function grants(): HasMany
    {
        return $this->hasMany(EntityGrant::class);
    }

    /**
     * @return HasMany<Property, $this>
     */
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function grantLevelFor(User $user): ?GrantLevel
    {
        $grant = $this->grants->firstWhere('user_id', $user->id);

        return $grant === null ? null : GrantLevel::from($grant->grant_level);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->whereHas('grants', fn (Builder $grants) => $grants->where('user_id', $user->id));
    }
}
