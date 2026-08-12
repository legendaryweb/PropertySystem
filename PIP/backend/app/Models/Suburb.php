<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Suburb extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'municipality_id',
        'name',
        'postal_code',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function complexes(): HasMany
    {
        return $this->hasMany(Complex::class);
    }
}
