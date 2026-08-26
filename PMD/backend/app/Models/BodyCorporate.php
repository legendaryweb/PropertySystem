<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BodyCorporate extends Model
{
    use HasUuids;

    protected $fillable = [
        'complex_id',
        'name',
        'managing_agent',
    ];

    public function complex(): BelongsTo
    {
        return $this->belongsTo(Complex::class);
    }
}
