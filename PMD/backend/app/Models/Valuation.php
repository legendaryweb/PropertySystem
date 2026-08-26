<?php

namespace App\Models;

use App\Domain\Reference\Checksum;
use App\Support\Dates;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $valued_on
 */
class Valuation extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'property_id',
        'amount_cents',
        'basis',
        'valued_on',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'valued_on' => 'date',
        ];
    }

    public function materialChecksum(): string
    {
        return Checksum::for([
            'amount_cents' => $this->amount_cents,
            'basis' => $this->basis,
            'valued_on' => Dates::iso($this->valued_on),
        ]);
    }
}
