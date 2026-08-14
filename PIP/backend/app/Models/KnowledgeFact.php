<?php

namespace App\Models;

use App\Domain\Knowledge\VerificationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KnowledgeFact extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'entity_type',
        'entity_id',
        'fact_key',
        'fact_value',
        'confidence',
        'verification_status',
        'presentation_level',
        'source_count',
        'evidence_count',
        'last_verified_at',
        'supersedes_id',
    ];

    protected function casts(): array
    {
        return [
            'fact_value' => 'array',
            'confidence' => 'decimal:4',
            'verification_status' => VerificationStatus::class,
            'last_verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supersedes_id');
    }

    public function supersededBy(): HasMany
    {
        return $this->hasMany(self::class, 'supersedes_id');
    }

    public function evidence(): BelongsToMany
    {
        return $this->belongsToMany(Evidence::class, 'fact_evidence');
    }
}
