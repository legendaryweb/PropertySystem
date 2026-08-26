<?php

namespace App\Models;

use App\Domain\Reference\Checksum;
use App\Support\Dates;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $statement_on
 */
class BondStatement extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'bond_id',
        'statement_on',
        'closing_balance_cents',
        'checksum',
    ];

    protected function casts(): array
    {
        return [
            'statement_on' => 'date',
            'closing_balance_cents' => 'integer',
        ];
    }

    public function materialChecksum(): string
    {
        return Checksum::for([
            'statement_on' => Dates::iso($this->statement_on),
            'closing_balance_cents' => $this->closing_balance_cents,
        ]);
    }
}
