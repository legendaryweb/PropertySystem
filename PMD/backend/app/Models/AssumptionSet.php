<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssumptionSet extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'name',
    ];

    public function assumptions(): HasMany
    {
        return $this->hasMany(Assumption::class);
    }
}
