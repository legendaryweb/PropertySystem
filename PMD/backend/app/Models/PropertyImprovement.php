<?php

namespace App\Models;

use App\Domain\Reference\Checksum;
use App\Support\Dates;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $commissioned_on
 */
class PropertyImprovement extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'property_id',
        'kind',
        'capital_cost_cents',
        'monthly_income_cents',
        'monthly_expense_cents',
        'commissioned_on',
    ];

    protected function casts(): array
    {
        return [
            'capital_cost_cents' => 'integer',
            'monthly_income_cents' => 'integer',
            'monthly_expense_cents' => 'integer',
            'commissioned_on' => 'date',
        ];
    }

    public function materialChecksum(): string
    {
        return Checksum::for([
            'kind' => $this->kind,
            'capital_cost_cents' => $this->capital_cost_cents,
            'monthly_income_cents' => $this->monthly_income_cents,
            'monthly_expense_cents' => $this->monthly_expense_cents,
            'commissioned_on' => Dates::iso($this->commissioned_on),
        ]);
    }
}
