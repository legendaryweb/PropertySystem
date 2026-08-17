<?php

namespace App\Models;

use Database\Factories\TaxYearFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $label
 * @property Carbon $start_date
 * @property Carbon $end_date
 */
class TaxYear extends Model
{
    /** @use HasFactory<TaxYearFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'label',
        'start_date',
        'end_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }
}
