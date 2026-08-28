<?php

namespace App\Models;

use App\Domain\CashFlow\PropertyCashFlow;
use App\Domain\Finance\PeriodKind;
use App\Domain\Finance\ValueLabel;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $period_on
 * @property PeriodKind $kind
 * @property ValueLabel $value_label
 * @property array<string, int> $figures
 * @property list<string>|null $assumption_ids
 */
class FinancialPeriod extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'property_id',
        'period_on',
        'kind',
        'value_label',
        'engine_version',
        'figures',
        'assumption_ids',
        'superseded_by',
    ];

    protected function casts(): array
    {
        return [
            'period_on' => 'date',
            'kind' => PeriodKind::class,
            'value_label' => ValueLabel::class,
            'figures' => 'array',
            'assumption_ids' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function toCashFlow(): PropertyCashFlow
    {
        return PropertyCashFlow::fromStoredFigures(
            $this->figures,
            $this->value_label instanceof ValueLabel
                ? $this->value_label
                : ValueLabel::from((string) $this->value_label),
        );
    }
}
