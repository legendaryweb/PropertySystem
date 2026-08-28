<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'original_filename',
        'storage_path',
        'checksum',
        'kind',
        'property_id',
    ];

    public function evidence(): HasMany
    {
        return $this->hasMany(Evidence::class);
    }
}
