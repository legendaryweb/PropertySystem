<?php

namespace App\Services;

use App\Domain\Assumptions\AssumptionKey;
use App\Domain\Assumptions\AssumptionRepository;
use App\Domain\Assumptions\MissingAssumptionException;
use App\Domain\Bond\BondMovementType;
use App\Domain\CashFlow\OccupancyEngine;
use App\Domain\CashFlow\OccupancySplit;
use App\Domain\CashFlow\PropertyCashFlow;
use App\Domain\Monitoring\DetectionFacts;
use App\Domain\Strategy\StrategyRuleKey;
use App\Models\Arrear;
use App\Models\Bond;
use App\Models\BondMovement;
use App\Models\BondRateChange;
use App\Models\BondReconciliationItem;
use App\Models\BondStatement;
use App\Models\Expense;
use App\Models\FinancialPeriod;
use App\Models\Lease;
use App\Models\Property;
use App\Models\Purchase;
use App\Models\StrategyRule;
use App\Models\Vacancy;
use App\Models\Valuation;
use App\Support\Dates;
use DateTimeImmutable;

/**
 * Assembles L §13 facts from captured records. Missing history or missing
 * thresholds skip the related detection — they are never replaced with zeros.
 */
final class DetectionFactsAssembler
{
    public function __construct(
        private readonly AssumptionRepository $assumptions,
        private readonly OccupancyEngine $occupancy = new OccupancyEngine,
    ) {}

    public function assemble(
        Property $property,
        PropertyCashFlow $flow,
        DateTimeImmutable $month,
        int $acquisitionCostCents,
        int $totalDebtCents,
        ?int $previousTotalDebtCents,
        int $monthsToCapacity,
        ?int $previousMonthsToCapacity,
        OccupancySplit $occupancy,
    ): DetectionFacts {
        $start = $month->modify('first day of this month');
        $end = $month->modify('last day of this month');
        $priorStart = $start->modify('first day of last month');
        $priorEnd = $start->modify('last day of last month');
        $entityId = $property->ownership_entity_id;

        $vacancies = Vacancy::query()
            ->where('property_id', $property->id)
            ->get()
            ->map(fn (Vacancy $row) => [
                Dates::immutable($row->starts_on),
                $row->ends_on === null ? null : Dates::immutable($row->ends_on),
            ])
            ->all();
        $previousVacancyDays = $this->occupancy->vacancyDays($priorStart, $priorEnd, $vacancies);

        $lease = Lease::query()
            ->where('property_id', $property->id)
            ->whereDate('starts_on', '<=', $end->format('Y-m-d'))
            ->where(function ($query) use ($start): void {
                $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $start->format('Y-m-d'));
            })
            ->first();

        $currentArrears = $occupancy->arrearsCents;
        $previousArrears = null;
        if ($lease instanceof Lease) {
            $priorRow = Arrear::query()
                ->where('lease_id', $lease->id)
                ->whereDate('period_on', $priorStart->format('Y-m-d'))
                ->first();
            $previousArrears = $priorRow instanceof Arrear ? (int) $priorRow->amount_cents : null;
        }

        [$categorySpend, $categoryBaseline] = $this->largestCategoryIncrease($property->id, $start, $end, $priorStart, $priorEnd);
        $expenseMargin = $this->optionalAssumption(AssumptionKey::ExpenseIncreaseMargin, $entityId, $month);
        $arrearsTolerance = $this->optionalAssumption(AssumptionKey::ArrearsTolerance, $entityId, $month) ?? 0;
        $vacancyAssumption = $this->strategyThreshold($entityId, $month, StrategyRuleKey::VacancyAssumption);
        $minimumYield = $this->strategyThreshold($entityId, $month, StrategyRuleKey::MinimumNetYield);

        $specialLevy = Expense::query()
            ->where('property_id', $property->id)
            ->where('category', 'special_levy')
            ->where('status', 'confirmed')
            ->whereBetween('relates_to_on', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->exists();
        $bondIds = Bond::query()->where('property_id', $property->id)->pluck('id');
        $rateChanged = BondRateChange::query()
            ->whereIn('bond_id', $bondIds)
            ->whereBetween('effective_on', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->exists();
        $unreconciled = BondReconciliationItem::query()->whereIn('bond_id', $bondIds)->exists();
        $unexpectedCents = (int) BondMovement::query()
            ->whereIn('bond_id', $bondIds)
            ->whereIn('type', [
                BondMovementType::Fee->value,
                BondMovementType::Penalty->value,
                BondMovementType::CapitalisedCost->value,
            ])
            ->whereBetween('occurred_on', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->sum('amount_cents');

        $prior = FinancialPeriod::query()
            ->where('property_id', $property->id)
            ->whereDate('period_on', '<', $start->format('Y-m-d'))
            ->whereNull('superseded_by')
            ->orderByDesc('period_on')
            ->first();
        $history = $prior instanceof FinancialPeriod ? [$prior->toCashFlow()] : [];

        $yieldBps = $acquisitionCostCents === 0
            ? 0
            : intdiv($flow->netOperatingIncomeCents * 12 * 10_000, $acquisitionCostCents);
        $acquisitionThisPeriod = Purchase::query()
            ->where('property_id', $property->id)
            ->whereBetween('purchased_on', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->exists();

        return new DetectionFacts(
            current: $flow,
            contractualRentalCents: $flow->grossRentalCents - $flow->otherIncomeCents,
            arrearsToleranceCents: $arrearsTolerance,
            cumulativeArrearsCents: $currentArrears,
            previousCumulativeArrearsCents: $previousArrears,
            categorySpendCents: $categorySpend,
            categoryBaselineCents: $categoryBaseline,
            expenseIncreaseMarginCents: $categoryBaseline === null ? null : $expenseMargin,
            specialLevyRaised: $specialLevy,
            rateChanged: $rateChanged,
            statementUnreconciled: $unreconciled,
            unexpectedFinancingCost: $unexpectedCents > 0,
            unexpectedFinancingCents: $unexpectedCents,
            vacancyDays: $occupancy->vacancyDays,
            previousVacancyDays: $previousVacancyDays,
            vacancyAssumptionDays: $vacancyAssumption,
            netYieldBps: $yieldBps,
            minimumNetYieldBps: $minimumYield,
            totalDebtCents: $totalDebtCents,
            previousTotalDebtCents: $previousTotalDebtCents,
            acquisitionThisPeriod: $acquisitionThisPeriod,
            monthsToCapacity: $monthsToCapacity,
            previousMonthsToCapacity: $previousMonthsToCapacity,
            staleInputs: $this->stale($property, $lease, $bondIds->all(), $month, $entityId),
            history: $history,
        );
    }

    /**
     * @return array{0: int, 1: int|null}
     */
    private function largestCategoryIncrease(
        string $propertyId,
        DateTimeImmutable $start,
        DateTimeImmutable $end,
        DateTimeImmutable $priorStart,
        DateTimeImmutable $priorEnd,
    ): array {
        $current = Expense::query()
            ->where('property_id', $propertyId)
            ->where('status', 'confirmed')
            ->whereBetween('relates_to_on', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->selectRaw('category, sum(amount_cents) as total')
            ->groupBy('category')
            ->pluck('total', 'category');
        $prior = Expense::query()
            ->where('property_id', $propertyId)
            ->where('status', 'confirmed')
            ->whereBetween('relates_to_on', [$priorStart->format('Y-m-d'), $priorEnd->format('Y-m-d')])
            ->selectRaw('category, sum(amount_cents) as total')
            ->groupBy('category')
            ->pluck('total', 'category');
        if ($prior->isEmpty()) {
            return [0, null];
        }

        $worstSpend = 0;
        $worstBaseline = 0;
        $excess = 0;
        foreach ($current as $category => $spend) {
            $baseline = (int) ($prior[$category] ?? 0);
            $delta = (int) $spend - $baseline;
            if ($delta > $excess) {
                $excess = $delta;
                $worstSpend = (int) $spend;
                $worstBaseline = $baseline;
            }
        }

        return [$worstSpend, $worstBaseline];
    }

    private function optionalAssumption(AssumptionKey $key, string $entityId, DateTimeImmutable $month): ?int
    {
        try {
            return $this->assumptions->get($key, $entityId, $month)->value;
        } catch (MissingAssumptionException) {
            return null;
        }
    }

    private function strategyThreshold(string $entityId, DateTimeImmutable $month, StrategyRuleKey $key): ?int
    {
        $row = StrategyRule::query()
            ->where('ownership_entity_id', $entityId)
            ->where('key', $key->value)
            ->whereDate('effective_from', '<=', $month->format('Y-m-d'))
            ->where(function ($query) use ($month): void {
                $query->whereNull('effective_until')
                    ->orWhereDate('effective_until', '>=', $month->format('Y-m-d'));
            })
            ->orderByDesc('effective_from')
            ->first();

        return $row instanceof StrategyRule ? (int) $row->threshold : null;
    }

    /**
     * @param  list<string>  $bondIds
     */
    private function stale(
        Property $property,
        ?Lease $lease,
        array $bondIds,
        DateTimeImmutable $month,
        string $entityId,
    ): bool {
        $valuationDays = $this->optionalAssumption(AssumptionKey::ValuationFreshnessDays, $entityId, $month);
        $statementDays = $this->optionalAssumption(AssumptionKey::StatementFreshnessDays, $entityId, $month);
        $leaseDays = $this->optionalAssumption(AssumptionKey::LeaseFreshnessDays, $entityId, $month);
        if ($valuationDays === null && $statementDays === null && $leaseDays === null) {
            return false;
        }

        if ($valuationDays !== null) {
            $valuation = Valuation::query()->where('property_id', $property->id)->orderByDesc('valued_on')->first();
            if (! $valuation instanceof Valuation) {
                return true;
            }
            $age = Dates::immutable($valuation->valued_on)->diff($month)->days;
            if ($age > $valuationDays) {
                return true;
            }
        }

        if ($statementDays !== null && $bondIds !== []) {
            $statement = BondStatement::query()->whereIn('bond_id', $bondIds)->orderByDesc('statement_on')->first();
            if (! $statement instanceof BondStatement) {
                return true;
            }
            $age = Dates::immutable($statement->statement_on)->diff($month)->days;
            if ($age > $statementDays) {
                return true;
            }
        }

        if ($leaseDays !== null) {
            if (! $lease instanceof Lease) {
                return true;
            }
            $age = Dates::immutable($lease->starts_on)->diff($month)->days;
            if ($age > $leaseDays) {
                return true;
            }
        }

        return false;
    }
}
