<?php

namespace App\Models;

use Database\Factories\TaxEntityFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxEntity extends Model
{
    /** @use HasFactory<TaxEntityFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'type',
        'name',
        'tax_reference_number',
        'created_by',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
