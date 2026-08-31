<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Acquisition\CostBasisCalculator;
use App\Domain\CashFlow\PropertyCashFlow;
use App\Domain\Finance\ValueLabel;
use App\Domain\Portfolio\PortfolioEngine;
use App\Domain\Portfolio\PropertyPosition;
use App\Http\Controllers\Concerns\AuthorizesEntities;
use App\Http\Controllers\Controller;
use App\Http\Resources\CashFlowResource;
use App\Models\OwnershipEntity;
use App\Models\Property;
use App\Models\Purchase;
use App\Models\Valuation;
use App\Services\AcquisitionCapacityService;
use App\Services\PropertyPerformanceService;
use App\Support\MoneyFormat;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortfolioController extends Controller
{
    use AuthorizesEntities;

    public function show(
        Request $request,
        string $ownership_entity,
        PropertyPerformanceService $performance,
        PortfolioEngine $portfolio,
        CostBasisCalculator $costBasis,
    ): JsonResponse {
        $ids = $request->query('entities');
        if (is_string($ids) && $ids !== '') {
            $entities = $this->entitiesIntegrableBy($request->user(), explode(',', $ids));
        } else {
            $entities = [$this->entityVisibleTo($request->user(), $ownership_entity)];
        }

        $month = new DateTimeImmutable((string) $request->query('month', now()->format('Y-m-01')));
        $positions = [];
        $cashFlows = [];
        foreach ($entities as $entity) {
            $properties = Property::query()->where('ownership_entity_id', $entity->id)->get();
            foreach ($properties as $property) {
                $flow = $performance->forMonth($property, $month);
                $cashFlows[] = $flow;
                $purchase = Purchase::query()->where('property_id', $property->id)->with('costs')->first();
                $basis = $costBasis->compute(
                    $purchase instanceof Purchase ? (int) $purchase->purchase_price_cents : 0,
                    $purchase instanceof Purchase ? (int) $purchase->deposit_cents : 0,
                    $purchase instanceof Purchase ? (int) $purchase->bond_funded_cents : 0,
                    $purchase instanceof Purchase
                        ? $purchase->costs->pluck('amount_cents')->map(fn ($cents) => (int) $cents)->all()
                        : [],
                );
                $valuation = Valuation::query()->where('property_id', $property->id)->orderByDesc('valued_on')->first();
                $positions[] = new PropertyPosition(
                    $property->id,
                    $basis->totalAcquisitionCostCents,
                    $valuation instanceof Valuation ? (int) $valuation->amount_cents : 0,
                    $performance->outstandingDebtCents($property, $month),
                    $flow,
                    (int) $property->ownership_share_bps,
                );
            }
        }

        $primary = $entities[0];
        $consolidated = $portfolio->consolidate($primary->id, $positions, ValueLabel::Calculated);

        return response()->json([
            'data' => [
                'ownership_entity_id' => $primary->id,
                'included_entities' => array_map(fn (OwnershipEntity $e) => ['id' => $e->id, 'legal_name' => $e->legal_name], $entities),
                'total_acquisition_cost' => MoneyFormat::decimal($consolidated->totalAcquisitionCostCents),
                'total_valuation' => $consolidated->totalValuationCents === 0 ? null : MoneyFormat::decimal($consolidated->totalValuationCents),
                'total_debt' => MoneyFormat::decimal($consolidated->totalDebtCents),
                'total_equity' => $consolidated->totalValuationCents === 0 ? null : MoneyFormat::decimal($consolidated->totalEquityCents),
                'total_rental' => MoneyFormat::decimal($consolidated->totalRentalCents),
                'total_expenses' => MoneyFormat::decimal($consolidated->totalExpensesCents),
                'total_profit' => MoneyFormat::decimal($consolidated->totalProfitCents),
                'total_cash_flow' => MoneyFormat::decimal($consolidated->totalCashFlowCents),
                'ltv_bps' => $consolidated->totalValuationCents === 0 ? null : $consolidated->ltvBps,
                'gross_yield_bps' => $consolidated->grossYieldBps,
                'net_yield_bps' => $consolidated->netYieldBps,
                'debt_service_bps' => $consolidated->debtServiceBps,
                'currency' => 'ZAR',
                'value_label' => $consolidated->label->value,
                'properties' => array_map(fn (PropertyCashFlow $flow) => (new CashFlowResource($flow))->toArray($request), $cashFlows),
            ],
        ]);
    }

    public function capacity(Request $request, string $ownership_entity, AcquisitionCapacityService $capacity): JsonResponse
    {
        $entity = $this->entityVisibleTo($request->user(), $ownership_entity);
        $month = new DateTimeImmutable((string) $request->query('month', now()->format('Y-m-01')));
        $result = $capacity->projectFor($entity->id, $month);

        return response()->json([
            'data' => [
                'available_capital' => MoneyFormat::decimal($result->availableCapitalCents),
                'required_capital' => MoneyFormat::decimal($result->requiredCapitalCents),
                'monthly_accumulation' => MoneyFormat::decimal($result->monthlyAccumulationCents),
                'protected_reserve' => MoneyFormat::decimal($result->protectedReserveCents),
                'months_to_capacity' => $result->monthsToCapacity,
                'value_label' => $result->label->value,
                'wording' => $result->wording,
                'assumption_ids' => $result->assumptionIds,
                'currency' => 'ZAR',
            ],
        ]);
    }
}
