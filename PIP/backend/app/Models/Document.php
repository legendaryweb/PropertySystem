<?php

namespace App\Models;

use App\Domain\Knowledge\DocumentType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'original_filename',
        'storage_path',
        'mime_type',
        'checksum',
        'document_type',
        'ocr_text',
        'ingested_at',
    ];

    protected function casts(): array
    {
        return [
            'document_type' => DocumentType::class,
            'ocr_text' => 'array',
            'ingested_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function evidenceItems(): HasMany
    {
        return $this->hasMany(Evidence::class);
    }
}
