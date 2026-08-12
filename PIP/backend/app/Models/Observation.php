<?php

namespace App\Models;

use App\Domain\Knowledge\ObservationType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Observation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'content',
        'entity_type',
        'entity_id',
        'observed_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ObservationType::class,
            'observed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
