<?php

namespace App\Models;

use App\Domain\Knowledge\SourceType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Evidence extends Model
{
    use HasFactory;

    protected $table = 'evidence';

    protected $fillable = [
        'user_id',
        'source',
        'source_type',
        'document_id',
        'url',
        'captured_date',
        'verified_date',
        'confidence',
        'verified',
        'checksum',
        'entity_type',
        'entity_id',
    ];

    protected function casts(): array
    {
        return [
            'source_type' => SourceType::class,
            'captured_date' => 'date',
            'verified_date' => 'date',
            'confidence' => 'decimal:4',
            'verified' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function knowledgeFacts(): BelongsToMany
    {
        return $this->belongsToMany(KnowledgeFact::class, 'fact_evidence');
    }
}
