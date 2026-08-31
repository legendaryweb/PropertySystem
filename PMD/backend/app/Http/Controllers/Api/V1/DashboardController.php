<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Acquisition\CostBasisCalculator;
use App\Domain\Assumptions\AssumptionKey;
use App\Domain\Assumptions\AssumptionRepository;
use App\Domain\Assumptions\MissingAssumptionException;
use App\Domain\CashFlow\PropertyCashFlow;
use App\Domain\Finance\ValueLabel;
use App\Domain\Monitoring\PerformanceMonitor;
use App\Domain\Monitoring\WarningComposer;
use App\Domain\Portfolio\PortfolioEngine;
use App\Domain\Portfolio\PropertyPosition;
use App\Domain\Strategy\StrategyActuals;
use App\Domain\Strategy\StrategyEvaluation;
use App\Domain\Strategy\StrategyRule;
use App\Domain\Strategy\StrategyRuleEngine;
use App\Domain\Strategy\StrategyRuleKey;
use App\Http\Controllers\Concerns\AuthorizesEntities;
use App\Http\Controllers\Controller;
use App\Http\Resources\CashFlowResource;
use App\Models\AcquisitionCapacityProjection;
use App\Models\Bond;
use App\Models\BondRateChange;
use App\Models\BondReconciliationItem;
use App\Models\OwnershipEntity;
use App\Models\Property;
use App\Models\Purchase;
use App\Models\ScenarioResult;
use App\Models\StrategyRule as StrategyRuleModel;
use App\Models\Valuation;
use App\Models\Warning;
use App\Services\AcquisitionCapacityService;
use App\Services\DetectionFactsAssembler;
use App\Services\PropertyPerformanceService;
use App\Support\MoneyFormat;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use AuthorizesEntities;

    public function show(
        Request $request,
        string $ownership_entity,
        PropertyPerformanceService $performance,
        PortfolioEngine $portfolio,
        CostBasisCalculator $costBasis,
        PerformanceMonitor $monitor,
        WarningComposer $composer,
        StrategyRuleEngine $strategy,
        AssumptionRepository $assumptions,
        AcquisitionCapacityService $capacity,
        DetectionFactsAssembler $assembler,
        StrategyActuals $actuals,
    ): JsonResponse {
        $entity = $this->entityVisibleTo($request->user(), $ownership_entity);
        $month = new DateTimeImmutable((string) $request->query('month', now()->format('Y-m-01')));
        $properties = Property::query()->where('ownership_entity_id', $entity->id)->with(['purchases.costs', 'bonds', 'valuations'])->get();
        $previousMonthEnd = $month->modify('first day of this month')->modify('-1 day');
        $previousCapacity = AcquisitionCapacityProjection::query()
            ->where('ownership_entity_id', $entity->id)
            ->whereDate('as_of', '<', $month->format('Y-m-d'))
            ->orderByDesc('as_of')
            ->first();

        $capacityProjection = $capacity->tryProjectFor($entity->id, $month);
        if ($capacityProjection !== null) {
            AcquisitionCapacityProjection::query()->updateOrCreate(
                [
                    'ownership_entity_id' => $entity->id,
                    'as_of' => $month->format('Y-m-d'),
                ],
                [
                    'available_capital_cents' => $capacityProjection->availableCapitalCents,
                    'required_capital_cents' => $capacityProjection->requiredCapitalCents,
                    'monthly_accumulation_cents' => $capacityProjection->monthlyAccumulationCents,
                    'protected_reserve_cents' => $capacityProjection->protectedReserveCents,
                    'months_to_capacity' => $capacityProjection->monthsToCapacity,
                    'assumption_ids' => $capacityProjection->assumptionIds,
                    'wording' => $capacityProjection->wording,
                    'value_label' => $capacityProjection->label->value,
                ],
            );
        }

        $availableCash = $this->availableCashCents($assumptions, $entity->id, $month);
        $rules = $this->rulesFor($entity, $month);
        $positions = [];
        $cashFlows = [];
        $warnings = [];
        $strategyRows = [];
        foreach ($properties as $property) {
            $flow = $performance->forMonth($property, $month);
            $occupancy = $performance->occupancyFor($property, $month);
            $purchase = $property->purchases->first();
            $basis = $costBasis->compute(
                $purchase instanceof Purchase ? (int) $purchase->purchase_price_cents : 0,
                $purchase instanceof Purchase ? (int) $purchase->deposit_cents : 0,
                $purchase instanceof Purchase ? (int) $purchase->bond_funded_cents : 0,
                $purchase instanceof Purchase
                    ? $purchase->costs->pluck('amount_cents')->map(fn ($cents) => (int) $cents)->all()
                    : [],
            );
            $valuation = $property->valuations->sortByDesc('valued_on')->first();
            $hasValuation = $valuation instanceof Valuation;
            $valuationCents = $hasValuation ? (int) $valuation->amount_cents : 0;
            $outstanding = $performance->outstandingDebtCents($property, $month);
            $cashFlows[] = [
                'property_id' => $property->id,
                'label' => $property->label,
                'flow' => $flow,
                'outstanding_cents' => $outstanding,
                'valuation_cents' => $valuationCents,
                'has_valuation' => $hasValuation,
                'acquisition_cost_cents' => $basis->totalAcquisitionCostCents,
                'vacancy_days' => $occupancy->vacancyDays,
            ];
            $positions[] = new PropertyPosition(
                $property->id,
                $basis->totalAcquisitionCostCents,
                $valuationCents,
                $outstanding,
                $flow,
                (int) $property->ownership_share_bps,
            );

            $previousDebt = $property->bonds->isEmpty()
                ? null
                : $performance->outstandingDebtCents($property, $previousMonthEnd);
            $detectionFacts = $assembler->assemble(
                $property,
                $flow,
                $month,
                $basis->totalAcquisitionCostCents,
                $outstanding,
                $previousDebt,
                $capacityProjection === null ? 0 : $capacityProjection->monthsToCapacity,
                $previousCapacity instanceof AcquisitionCapacityProjection ? (int) $previousCapacity->months_to_capacity : null,
                $occupancy,
            );
            $detections = $monitor->detect($detectionFacts);
            $evaluations = $strategy->evaluate(
                $actuals->forProperty(
                    $flow,
                    $basis->totalAcquisitionCostCents,
                    $valuationCents,
                    $outstanding,
                    $occupancy->vacancyDays,
                ),
                $rules,
            );
            foreach ($this->serializeEvaluations($evaluations, $property->id) as $row) {
                $strategyRows[] = $row;
            }
            foreach ($composer->compose($detections, $evaluations) as $row) {
                $warnings[] = $row;
                $this->persistWarning($entity->id, $property->id, $row, $month);
            }
        }

        $consolidated = $portfolio->consolidate($entity->id, $positions, ValueLabel::Calculated);
        $portfolioEvaluations = $strategy->evaluate($actuals->forPortfolio($consolidated, $availableCash), $rules);
        foreach ($this->serializeEvaluations($portfolioEvaluations, null) as $row) {
            $strategyRows[] = $row;
        }
        foreach ($composer->compose([], $portfolioEvaluations) as $row) {
            $warnings[] = $row;
            $this->persistWarning($entity->id, null, $row, $month);
        }

        $interestCost = 0;
        $principalReduction = 0;
        $totalRental = 0;
        $totalExpenses = 0;
        foreach ($cashFlows as $row) {
            $interestCost += $row['flow']->financingCostCents;
            $principalReduction += $row['flow']->debtReductionCents;
            $totalRental += $row['flow']->grossRentalCents;
            $totalExpenses += $row['flow']->operatingExpensesCents;
        }
        $rateChanges = BondRateChange::query()
            ->where('ownership_entity_id', $entity->id)
            ->whereBetween('effective_on', [$month->modify('first day of this month')->format('Y-m-d'), $month->modify('last day of this month')->format('Y-m-d')])
            ->count();
        $unreconciled = BondReconciliationItem::query()
            ->where('ownership_entity_id', $entity->id)
            ->count();
        $upcoming = Bond::query()
            ->where('ownership_entity_id', $entity->id)
            ->get()
            ->map(fn ($bond) => [
                'bond_id' => $bond->id,
                'bank' => $bond->bank,
                'payment_day' => $bond->payment_day,
                'scheduled_repayment' => MoneyFormat::decimal($bond->scheduled_repayment_cents),
                'currency' => 'ZAR',
            ])
            ->all();

        $capacityPayload = $capacityProjection === null ? null : [
            'available_capital' => MoneyFormat::decimal($capacityProjection->availableCapitalCents),
            'required_capital' => MoneyFormat::decimal($capacityProjection->requiredCapitalCents),
            'monthly_accumulation' => MoneyFormat::decimal($capacityProjection->monthlyAccumulationCents),
            'protected_reserve' => MoneyFormat::decimal($capacityProjection->protectedReserveCents),
            'months_to_capacity' => $capacityProjection->monthsToCapacity,
            'value_label' => $capacityProjection->label->value,
            'wording' => $capacityProjection->wording,
            'assumption_ids' => $capacityProjection->assumptionIds,
            'currency' => 'ZAR',
        ];

        $scenarioRows = ScenarioResult::query()
            ->where('ownership_entity_id', $entity->id)
            ->orderByDesc('created_at')
            ->limit(2)
            ->get();

        return response()->json([
            'data' => [
                'ownership_entity_id' => $entity->id,
                'month' => $month->format('Y-m-d'),
                'as_of' => $month->format('Y-m-d'),
                'portfolio' => [
                    'total_acquisition_cost' => MoneyFormat::decimal($consolidated->totalAcquisitionCostCents),
                    'total_valuation' => $consolidated->totalValuationCents === 0 ? null : MoneyFormat::decimal($consolidated->totalValuationCents),
                    'total_debt' => MoneyFormat::decimal($consolidated->totalDebtCents),
                    'total_equity' => $consolidated->totalValuationCents === 0 ? null : MoneyFormat::decimal($consolidated->totalEquityCents),
                    'total_rental' => MoneyFormat::decimal($totalRental),
                    'total_expenses' => MoneyFormat::decimal($totalExpenses),
                    'total_profit' => MoneyFormat::decimal($consolidated->totalProfitCents),
                    'total_cash_flow' => MoneyFormat::decimal($consolidated->totalCashFlowCents),
                    'ltv_bps' => $consolidated->totalValuationCents === 0 ? null : $consolidated->ltvBps,
                    'ltv_numerator' => MoneyFormat::decimal($consolidated->totalDebtCents),
                    'ltv_denominator' => $consolidated->totalValuationCents === 0 ? null : MoneyFormat::decimal($consolidated->totalValuationCents),
                    'gross_yield_bps' => $consolidated->grossYieldBps,
                    'net_yield_bps' => $consolidated->netYieldBps,
                    'debt_service_bps' => $consolidated->debtServiceBps,
                    'debt_service_numerator' => MoneyFormat::decimal($this->totalBondPayment($cashFlows)),
                    'debt_service_denominator' => MoneyFormat::decimal($consolidated->totalNoiCents),
                    'yield_numerator' => MoneyFormat::decimal($consolidated->totalNoiCents),
                    'yield_denominator' => MoneyFormat::decimal($consolidated->totalAcquisitionCostCents),
                    'months_to_capacity' => $capacityProjection === null ? null : $capacityProjection->monthsToCapacity,
                    'currency' => 'ZAR',
                    'value_label' => $consolidated->label->value,
                ],
                'properties' => array_map(fn (array $row) => [
                    'property_id' => $row['property_id'],
                    'label' => $row['label'],
                    ...(new CashFlowResource($row['flow']))->toArray($request),
                    'outstanding_debt' => MoneyFormat::decimal($row['outstanding_cents']),
                    'valuation' => $row['has_valuation'] ? MoneyFormat::decimal($row['valuation_cents']) : null,
                    'equity' => $row['has_valuation'] ? MoneyFormat::decimal($row['valuation_cents'] - $row['outstanding_cents']) : null,
                    'vacancy_days' => $row['vacancy_days'],
                    'net_yield_bps' => $this->yieldBps($row['flow']->netOperatingIncomeCents, $row['acquisition_cost_cents']),
                    'gross_yield_bps' => $this->yieldBps($row['flow']->vacancyAdjustedRentalCents, $row['acquisition_cost_cents']),
                ], $cashFlows),
                'financing' => [
                    'total_debt' => MoneyFormat::decimal($consolidated->totalDebtCents),
                    'interest_cost' => MoneyFormat::decimal($interestCost),
                    'principal_reduction' => MoneyFormat::decimal($principalReduction),
                    'rate_changes_this_month' => $rateChanges,
                    'unreconciled_statements' => $unreconciled,
                    'upcoming_repayments' => $upcoming,
                    'currency' => 'ZAR',
                    'value_label' => ValueLabel::Calculated->value,
                ],
                'capacity' => $capacityPayload,
                'forecast' => [
                    'cash_position' => $capacityPayload === null ? null : $capacityPayload['available_capital'],
                    'debt_position' => MoneyFormat::decimal($consolidated->totalDebtCents),
                    'projected_equity' => $consolidated->totalValuationCents === 0
                        ? null
                        : MoneyFormat::decimal($consolidated->totalEquityCents + $principalReduction),
                    'capacity' => $capacityPayload,
                    'scenario_comparison' => $scenarioRows->map(fn (ScenarioResult $row) => [
                        'id' => $row->id,
                        'base' => $row->base,
                        'modified' => $row->modified,
                        'value_label' => $row->value_label,
                    ])->all(),
                    'value_label' => $capacityPayload === null ? ValueLabel::Calculated->value : ValueLabel::Projected->value,
                    'currency' => 'ZAR',
                ],
                'strategy' => $strategyRows,
                'warnings' => $warnings,
            ],
        ]);
    }

    /**
     * @return list<StrategyRule>
     */
    private function rulesFor(OwnershipEntity $entity, DateTimeImmutable $month): array
    {
        return StrategyRuleModel::query()
            ->where('ownership_entity_id', $entity->id)
            ->whereDate('effective_from', '<=', $month->format('Y-m-d'))
            ->where(function ($query) use ($month): void {
                $query->whereNull('effective_until')
                    ->orWhereDate('effective_until', '>=', $month->format('Y-m-d'));
            })
            ->get()
            ->map(fn (StrategyRuleModel $row) => new StrategyRule(
                $row->id,
                $row->key instanceof StrategyRuleKey ? $row->key : StrategyRuleKey::from((string) $row->key),
                (int) $row->threshold,
                (int) $row->watch_band,
            ))
            ->all();
    }

    /**
     * @param  list<StrategyEvaluation>  $evaluations
     * @return list<array{key: string, status: string, actual: int, threshold: int, wording: string, property_id: string|null}>
     */
    private function serializeEvaluations(array $evaluations, ?string $propertyId): array
    {
        return array_map(fn (StrategyEvaluation $row) => [
            'key' => $row->key->value,
            'status' => $row->status->value,
            'actual' => $row->actual,
            'threshold' => $row->threshold,
            'wording' => $row->wording,
            'property_id' => $propertyId,
        ], $evaluations);
    }

    private function availableCashCents(AssumptionRepository $assumptions, string $entityId, DateTimeImmutable $month): ?int
    {
        try {
            return $assumptions->get(AssumptionKey::AvailableCash, $entityId, $month)->value;
        } catch (MissingAssumptionException) {
            return null;
        }
    }

    private function yieldBps(int $numeratorCents, int $acquisitionCostCents): ?int
    {
        if ($acquisitionCostCents === 0) {
            return null;
        }

        return intdiv($numeratorCents * 12 * 10_000, $acquisitionCostCents);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function persistWarning(string $entityId, ?string $propertyId, array $row, DateTimeImmutable $month): void
    {
        Warning::query()->updateOrCreate(
            [
                'ownership_entity_id' => $entityId,
                'property_id' => $propertyId,
                'code' => $row['code'],
                'period_on' => $month->format('Y-m-d'),
            ],
            [
                'value_label' => $row['label'],
                'wording' => $row['wording'],
                'actual_cents' => $row['actual_cents'],
                'threshold_cents' => $row['threshold_cents'],
            ],
        );
    }

    /**
     * @param  list<array{flow: PropertyCashFlow}>  $cashFlows
     */
    private function totalBondPayment(array $cashFlows): int
    {
        $total = 0;
        foreach ($cashFlows as $row) {
            $total += $row['flow']->totalBondPaymentCents;
        }

        return $total;
    }
}
