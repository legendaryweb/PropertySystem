<?php

namespace App\Services;

use App\Domain\Bond\AmortisationPeriod;
use App\Domain\CashFlow\OccupancyEngine;
use App\Domain\CashFlow\OccupancySplit;
use App\Domain\CashFlow\PropertyCashFlow;
use App\Domain\CashFlow\PropertyCashFlowEngine;
use App\Domain\Finance\PeriodKind;
use App\Domain\Finance\ValueLabel;
use App\Domain\Operations\LeaseRentSchedule;
use App\Models\Arrear;
use App\Models\Bond;
use App\Models\Calculation;
use App\Models\Expense;
use App\Models\Lease;
use App\Models\LeaseEscalation;
use App\Models\OtherIncome;
use App\Models\OwnershipEntity;
use App\Models\Property;
use App\Models\PropertyImprovement;
use App\Models\RentalReceipt;
use App\Models\Vacancy;
use App\Support\Dates;
use DateTimeImmutable;

final class PropertyPerformanceService
{
    public function __construct(
        private readonly TaxPublisher $tax,
        private readonly PropertyCashFlowEngine $cashFlow = new PropertyCashFlowEngine,
        private readonly BondScheduleService $bonds = new BondScheduleService,
        private readonly FinancialPeriodRecorder $periods = new FinancialPeriodRecorder,
        private readonly BondScheduleRecorder $schedules = new BondScheduleRecorder,
        private readonly OccupancyEngine $occupancy = new OccupancyEngine,
        private readonly LeaseRentSchedule $rents = new LeaseRentSchedule,
        private readonly ArrearRecorder $arrears = new ArrearRecorder,
    ) {}

    public function forMonth(Property $property, DateTimeImmutable $month, bool $persist = false, int $rateDeltaBps = 0): PropertyCashFlow
    {
        if ($persist && $rateDeltaBps !== 0) {
            throw new \InvalidArgumentException('A rate-shifted projection must not persist.');
        }
        $start = $month->modify('first day of this month');
        $end = $month->modify('last day of this month');

        $lease = $this->leaseFor($property, $start, $end);
        $split = $this->occupancyFor($property, $month, $lease);
        $contractual = $lease instanceof Lease ? $this->contractualRentOn($lease, $start) : 0;

        $improvements = PropertyImprovement::query()->where('property_id', $property->id)->get();
        $otherIncome = (int) $improvements->sum('monthly_income_cents');
        $otherIncome += (int) OtherIncome::query()
            ->where('property_id', $property->id)
            ->whereBetween('relates_to_on', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->sum('amount_cents');
        $improvementOpex = (int) $improvements->sum('monthly_expense_cents');

        $opex = (int) Expense::query()
            ->where('property_id', $property->id)
            ->where('status', 'confirmed')
            ->whereBetween('relates_to_on', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->sum('amount_cents');
        $opex += $improvementOpex;

        $interest = 0;
        $capital = 0;
        $additional = 0;
        $payment = 0;
        $monthPeriod = null;
        $bond = Bond::query()->where('property_id', $property->id)->with(['rateChanges', 'movements', 'statements'])->first();
        if ($bond !== null && $bond->rateChanges->isNotEmpty()) {
            $schedule = $this->schedule($bond, $end, $rateDeltaBps);
            foreach ($schedule as $period) {
                if ($period->periodStart->format('Y-m') === $start->format('Y-m')) {
                    $interest = $period->interestCents;
                    $capital = $period->capitalCents;
                    $additional = $period->additionalCapitalCents;
                    $payment = $period->totalPaymentCents;
                    $monthPeriod = $period;
                }
            }
        }

        if ($persist && $lease !== null) {
            $this->arrears->record($lease, $start, $split, $contractual);
        }

        $flow = $this->cashFlow->compute(
            $contractual,
            $otherIncome,
            $split->vacancyCents,
            $split->unrecoverableArrearsCents,
            $opex,
            $interest,
            $capital,
            $additional,
            $payment,
            ValueLabel::Calculated,
            $split->receivedCents,
        );

        if ($persist) {
            $this->periods->record($property, $start, $flow, PeriodKind::Current);
            Calculation::query()->create([
                'ownership_entity_id' => $property->ownership_entity_id,
                'property_id' => $property->id,
                'engine' => 'PropertyCashFlowEngine',
                'engine_version' => PropertyCashFlowEngine::VERSION,
                'inputs' => [
                    'contractual_rental_cents' => $contractual,
                    'other_income_cents' => $otherIncome,
                    'vacancy_cents' => $split->vacancyCents,
                    'operating_expenses_cents' => $opex,
                    'bond_interest_cents' => $interest,
                    'bond_capital_cents' => $capital,
                    'additional_capital_cents' => $additional,
                    'total_bond_payment_cents' => $payment,
                ],
                'assumption_ids' => [],
                'result' => [
                    'profit_after_interest_cents' => $flow->profitAfterInterestCents,
                    'net_cash_flow_cents' => $flow->netCashFlowCents,
                ],
                'as_of' => $start,
            ]);
            if ($bond !== null && $monthPeriod instanceof AmortisationPeriod) {
                $stored = $this->schedules->persist($bond, $monthPeriod);
                $entity = $property->ownershipEntity ?? OwnershipEntity::query()->find($property->ownership_entity_id);
                if ($entity instanceof OwnershipEntity) {
                    $this->tax->bondInterest($stored, $property, $entity);
                    $this->tax->bondCapital($stored, $property, $entity);
                }
            }
        }

        return $flow;
    }

    public function outstandingDebtCents(Property $property, DateTimeImmutable $asAt): int
    {
        $bond = Bond::query()->where('property_id', $property->id)->with(['rateChanges', 'movements', 'statements'])->first();
        if ($bond === null || $bond->rateChanges->isEmpty()) {
            return 0;
        }
        $schedule = $this->schedule($bond, $asAt, 0);

        return $schedule === [] ? (int) $bond->original_principal_cents : $schedule[array_key_last($schedule)]->closingCents;
    }

    /**
     * @return list<AmortisationPeriod>
     */
    public function schedule(Bond $bond, DateTimeImmutable $through, int $rateDeltaBps = 0): array
    {
        return $this->bonds->forBond($bond, $through, $rateDeltaBps);
    }

    public function contractualRentOn(Lease $lease, DateTimeImmutable $on): int
    {
        $lease->loadMissing('escalations');

        return $this->rents->rentOn(
            (int) $lease->contractual_rent_cents,
            $lease->escalations
                ->map(fn (LeaseEscalation $row) => [Dates::immutable($row->effective_on), (int) $row->new_rent_cents])
                ->all(),
            $on,
            (int) $lease->escalation_bps,
            Dates::immutable($lease->starts_on),
            $lease->escalation_month !== null ? (int) $lease->escalation_month : null,
        );
    }

    public function occupancyFor(Property $property, DateTimeImmutable $month, ?Lease $lease = null): OccupancySplit
    {
        $start = $month->modify('first day of this month');
        $end = $month->modify('last day of this month');
        $lease ??= $this->leaseFor($property, $start, $end);
        $contractual = $lease instanceof Lease ? $this->contractualRentOn($lease, $start) : 0;
        $received = 0;
        $writtenOff = 0;
        if ($lease instanceof Lease) {
            $received = (int) RentalReceipt::query()
                ->where('lease_id', $lease->id)
                ->where('status', 'confirmed')
                ->whereBetween('received_on', [$start->format('Y-m-d'), $end->format('Y-m-d')])
                ->sum('amount_cents');
            $writtenOff = (int) Arrear::query()
                ->where('lease_id', $lease->id)
                ->whereDate('period_on', $start->format('Y-m-d'))
                ->value('written_off_cents');
        }
        $ranges = Vacancy::query()
            ->where('property_id', $property->id)
            ->get()
            ->map(fn (Vacancy $row) => [
                Dates::immutable($row->starts_on),
                $row->ends_on === null ? null : Dates::immutable($row->ends_on),
            ])
            ->all();
        $days = $this->occupancy->vacancyDays($start, $end, $ranges);

        return $this->occupancy->split($contractual, $received, $days, (int) $end->format('j'), $writtenOff);
    }

    private function leaseFor(Property $property, DateTimeImmutable $start, DateTimeImmutable $end): ?Lease
    {
        return Lease::query()
            ->where('property_id', $property->id)
            ->whereDate('starts_on', '<=', $end->format('Y-m-d'))
            ->where(function ($query) use ($start): void {
                $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $start->format('Y-m-d'));
            })
            ->first();
    }
}
