<?php

namespace App\Models;

use App\Domain\Reference\Checksum;
use App\Support\Dates;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $received_on
 */
class RentalReceipt extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'lease_id',
        'received_on',
        'amount_cents',
        'status',
        'checksum',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'received_on' => 'date',
        ];
    }

    public function materialChecksum(): string
    {
        return Checksum::for([
            'amount_cents' => $this->amount_cents,
            'received_on' => Dates::iso($this->received_on),
            'status' => $this->status,
        ]);
    }
}
