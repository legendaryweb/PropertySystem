<?php

namespace App\Services;

use App\Domain\CashFlow\PropertyCashFlow;
use App\Domain\CashFlow\PropertyCashFlowEngine;
use App\Domain\Finance\PeriodKind;
use App\Domain\Period\PeriodBuilder;
use App\Models\FinancialPeriod;
use App\Models\Property;
use DateTimeImmutable;

final class FinancialPeriodRecorder
{
    public function __construct(private readonly PeriodBuilder $builder = new PeriodBuilder) {}

    public function record(
        Property $property,
        DateTimeImmutable $month,
        PropertyCashFlow $flow,
        PeriodKind $kind,
        array $assumptionIds = [],
    ): FinancialPeriod {
        $snapshot = $this->builder->month($month, $kind, $flow, PropertyCashFlowEngine::VERSION, $assumptionIds);
        $row = FinancialPeriod::query()->create([
            'ownership_entity_id' => $property->ownership_entity_id,
            'property_id' => $property->id,
            'period_on' => $snapshot->periodOn->format('Y-m-d'),
            'kind' => $snapshot->kind->value,
            'value_label' => $snapshot->label->value,
            'engine_version' => $snapshot->engineVersion,
            'figures' => $snapshot->figures,
            'assumption_ids' => $snapshot->assumptionIds,
        ]);

        if ($kind !== PeriodKind::Projected) {
            FinancialPeriod::query()
                ->where('property_id', $property->id)
                ->whereDate('period_on', $snapshot->periodOn->format('Y-m-d'))
                ->where('kind', PeriodKind::Projected->value)
                ->whereNull('superseded_by')
                ->update(['superseded_by' => $row->id]);
        }

        return $row;
    }
}
