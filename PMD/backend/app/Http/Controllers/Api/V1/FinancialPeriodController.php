<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Finance\PeriodKind;
use App\Domain\Finance\ValueLabel;
use App\Domain\Period\PeriodBuilder;
use App\Http\Controllers\Concerns\AuthorizesEntities;
use App\Http\Controllers\Controller;
use App\Models\FinancialPeriod;
use App\Models\OwnershipEntity;
use App\Models\Property;
use App\Support\Dates;
use App\Support\MoneyFormat;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinancialPeriodController extends Controller
{
    use AuthorizesEntities;

    public function index(Request $request, Property $property): JsonResponse
    {
        $this->entityVisibleTo($request->user(), $property->ownership_entity_id);
        $rows = FinancialPeriod::query()
            ->where('property_id', $property->id)
            ->orderByDesc('period_on')
            ->orderBy('kind')
            ->get();

        return response()->json([
            'data' => $rows->map(function (FinancialPeriod $row): array {
                return [
                    'id' => $row->id,
                    'period_on' => Dates::iso($row->period_on),
                    'kind' => $row->kind->value,
                    'value_label' => $row->value_label->value,
                    'engine_version' => $row->engine_version,
                    'figures' => $this->decimalFigures($row->figures),
                    'assumption_ids' => $row->assumption_ids,
                    'superseded_by' => $row->superseded_by,
                    'currency' => 'ZAR',
                ];
            }),
        ]);
    }

    public function year(Request $request, Property $property, PeriodBuilder $builder): JsonResponse
    {
        $this->entityVisibleTo($request->user(), $property->ownership_entity_id);
        $year = (int) $request->query('year', now()->format('Y'));
        $entity = OwnershipEntity::query()->findOrFail($property->ownership_entity_id);
        $startMonth = (int) ($entity->financial_year_start_month ?: 1);
        $start = new DateTimeImmutable(sprintf('%d-%02d-01', $year, $startMonth));
        $months = [];
        for ($i = 0; $i < 12; $i++) {
            $periodOn = $start->modify("+{$i} months")->format('Y-m-d');
            $row = FinancialPeriod::query()
                ->where('property_id', $property->id)
                ->whereDate('period_on', $periodOn)
                ->whereNull('superseded_by')
                ->where('kind', '!=', PeriodKind::Projected->value)
                ->orderByDesc('created_at')
                ->first();
            if ($row === null) {
                return response()->json([
                    'code' => 'validation_failed',
                    'message' => "Annual roll-up requires every month. Missing {$periodOn}.",
                ], 422);
            }
            $months[] = $builder->month(
                Dates::immutable($row->period_on),
                $row->kind instanceof PeriodKind ? $row->kind : PeriodKind::from((string) $row->kind),
                $row->toCashFlow(),
                $row->engine_version,
                $row->assumption_ids ?? [],
                $row->id,
            );
        }
        $annual = $builder->year($months);

        return response()->json([
            'data' => [
                'period_on' => $annual->periodOn->format('Y-m-d'),
                'kind' => $annual->kind->value,
                'value_label' => ValueLabel::Calculated->value,
                'engine_version' => $annual->engineVersion,
                'figures' => $this->decimalFigures($annual->figures),
                'currency' => 'ZAR',
                'months' => 12,
            ],
        ]);
    }

    /**
     * Integer cents in, decimal strings out. MoneyFormat::decimal(int) never
     * returns null (L §11).
     *
     * @param  array<string, int>  $figures
     * @return array<string, string>
     */
    private function decimalFigures(array $figures): array
    {
        $formatted = [];
        foreach ($figures as $key => $cents) {
            $formatted[$key] = (string) MoneyFormat::decimal($cents);
        }

        return $formatted;
    }
}
