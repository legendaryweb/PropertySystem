<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OcrCache extends Model
{
    use HasFactory;

    protected $table = 'ocr_cache';

    public $timestamps = false;

    protected $fillable = [
        'checksum',
        'provider',
        'text',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
