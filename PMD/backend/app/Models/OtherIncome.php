<?php

namespace App\Models;

use App\Domain\Operations\OtherIncomeKind;
use App\Domain\Reference\Checksum;
use App\Support\Dates;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property OtherIncomeKind $kind
 * @property Carbon $occurred_on
 * @property Carbon $relates_to_on
 */
class OtherIncome extends Model
{
    use HasUuids;

    protected $table = 'other_incomes';

    protected $fillable = [
        'ownership_entity_id',
        'property_id',
        'kind',
        'amount_cents',
        'occurred_on',
        'relates_to_on',
        'note',
        'document_id',
        'checksum',
    ];

    protected function casts(): array
    {
        return [
            'kind' => OtherIncomeKind::class,
            'amount_cents' => 'integer',
            'occurred_on' => 'date',
            'relates_to_on' => 'date',
        ];
    }

    public function materialChecksum(): string
    {
        return Checksum::for([
            'kind' => $this->kind,
            'amount_cents' => $this->amount_cents,
            'occurred_on' => Dates::iso($this->occurred_on),
            'relates_to_on' => Dates::iso($this->relates_to_on),
        ]);
    }
}
