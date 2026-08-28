<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complex extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'name',
        'suburb',
    ];

    /**
     * @return HasMany<BodyCorporate, $this>
     */
    public function bodyCorporates(): HasMany
    {
        return $this->hasMany(BodyCorporate::class);
    }

    /**
     * @return HasMany<AgmRecord, $this>
     */
    public function agmRecords(): HasMany
    {
        return $this->hasMany(AgmRecord::class);
    }
}
