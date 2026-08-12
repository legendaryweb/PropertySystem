<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiResponseCache extends Model
{
    use HasFactory;

    protected $table = 'ai_response_cache';

    public $timestamps = false;

    protected $fillable = [
        'input_hash',
        'provider',
        'task',
        'request_json',
        'response_json',
        'confidence',
    ];

    protected function casts(): array
    {
        return [
            'request_json' => 'array',
            'response_json' => 'array',
            'confidence' => 'decimal:4',
            'created_at' => 'datetime',
        ];
    }
}
