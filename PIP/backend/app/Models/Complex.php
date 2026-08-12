<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Complex extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'suburb_id',
        'developer_id',
        'managing_agent_id',
        'body_corporate_id',
        'name',
        'construction_year',
        'unit_count',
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

    public function suburb(): BelongsTo
    {
        return $this->belongsTo(Suburb::class);
    }

    public function developer(): BelongsTo
    {
        return $this->belongsTo(Developer::class);
    }

    public function managingAgent(): BelongsTo
    {
        return $this->belongsTo(ManagingAgent::class);
    }

    public function bodyCorporate(): BelongsTo
    {
        return $this->belongsTo(BodyCorporate::class);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }
}
