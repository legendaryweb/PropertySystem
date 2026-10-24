<?php

namespace App\Models;

use App\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<string, mixed> $inputs
 * @property array<string, mixed> $outputs
 */
class CalculationSnapshot extends Model
{
    use AppendOnly, HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'engine',
        'engine_version',
        'entity_type',
        'entity_id',
        'inputs',
        'outputs',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'inputs' => 'array',
            'outputs' => 'array',
            'calculated_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
