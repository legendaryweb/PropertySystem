<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Property extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'complex_id',
        'suburb_id',
        'estate_agent_id',
        'address',
        'latitude',
        'longitude',
        'bedrooms',
        'bathrooms',
        'listing_price',
        'monthly_levies',
        'monthly_rates',
        'description',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'listing_price' => 'decimal:2',
            'monthly_levies' => 'decimal:2',
            'monthly_rates' => 'decimal:2',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function complex(): BelongsTo
    {
        return $this->belongsTo(Complex::class);
    }

    public function suburb(): BelongsTo
    {
        return $this->belongsTo(Suburb::class);
    }

    public function estateAgent(): BelongsTo
    {
        return $this->belongsTo(EstateAgent::class);
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class);
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    public function priceHistory(): HasMany
    {
        return $this->hasMany(ListingPricePoint::class);
    }
}
