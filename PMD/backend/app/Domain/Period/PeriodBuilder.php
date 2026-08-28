<?php

namespace App\Domain\Period;

use App\Domain\CashFlow\PropertyCashFlow;
use App\Domain\Finance\PeriodKind;
use App\Domain\Finance\ValueLabel;
use DateTimeImmutable;

final class PeriodBuilder
{
    public const VERSION = '1';

    public function month(
        DateTimeImmutable $month,
        PeriodKind $kind,
        PropertyCashFlow $flow,
        string $engineVersion,
        array $assumptionIds = [],
        ?string $id = null,
    ): PeriodSnapshot {
        $periodOn = $month->modify('first day of this month')->setTime(0, 0);

        return new PeriodSnapshot(
            periodOn: $periodOn,
            kind: $kind,
            label: $flow->label,
            figures: [
                'gross_rental_cents' => $flow->grossRentalCents,
                'other_income_cents' => $flow->otherIncomeCents,
                'vacancy_adjusted_rental_cents' => $flow->vacancyAdjustedRentalCents,
                'operating_expenses_cents' => $flow->operatingExpensesCents,
                'net_operating_income_cents' => $flow->netOperatingIncomeCents,
                'financing_cost_cents' => $flow->financingCostCents,
                'profit_after_interest_cents' => $flow->profitAfterInterestCents,
                'bond_capital_cents' => $flow->bondCapitalCents,
                'total_bond_payment_cents' => $flow->totalBondPaymentCents,
                'net_cash_flow_cents' => $flow->netCashFlowCents,
                'debt_reduction_cents' => $flow->debtReductionCents,
                'received_rental_cents' => $flow->receivedRentalCents,
            ],
            assumptionIds: $assumptionIds,
            engineVersion: $engineVersion,
            id: $id,
        );
    }

    /**
     * Annual figures are the sum of months, never independently computed (L §12).
     *
     * @param  list<PeriodSnapshot>  $months
     */
    public function year(array $months): PeriodSnapshot
    {
        if ($months === []) {
            throw new \InvalidArgumentException('An annual roll-up requires at least one month.');
        }

        $figures = [];
        $ids = [];
        foreach ($months as $month) {
            foreach ($month->figures as $key => $cents) {
                $figures[$key] = ($figures[$key] ?? 0) + $cents;
            }
            foreach ($month->assumptionIds as $id) {
                $ids[] = $id;
            }
        }

        return new PeriodSnapshot(
            periodOn: $months[0]->periodOn,
            kind: PeriodKind::Historical,
            label: ValueLabel::Calculated,
            figures: $figures,
            assumptionIds: array_values(array_unique($ids)),
            engineVersion: self::VERSION,
        );
    }

    /**
     * An actual arriving for a projected period supersedes it. The projected
     * snapshot is returned unchanged except for `supersededBy`; the actual is
     * a new snapshot. Nothing is deleted.
     *
     * @return array{projected: PeriodSnapshot, actual: PeriodSnapshot}
     */
    public function supersede(PeriodSnapshot $projected, PeriodSnapshot $actual, string $actualId): array
    {
        if ($projected->kind !== PeriodKind::Projected) {
            throw new \InvalidArgumentException('Only a projected period can be superseded.');
        }
        if ($actual->kind === PeriodKind::Projected) {
            throw new \InvalidArgumentException('A projection cannot supersede a projection.');
        }
        if ($projected->periodOn->format('Y-m') !== $actual->periodOn->format('Y-m')) {
            throw new \InvalidArgumentException('Supersession requires the same calendar month.');
        }

        return [
            'projected' => new PeriodSnapshot(
                $projected->periodOn,
                $projected->kind,
                $projected->label,
                $projected->figures,
                $projected->assumptionIds,
                $projected->engineVersion,
                $projected->id,
                $actualId,
            ),
            'actual' => new PeriodSnapshot(
                $actual->periodOn,
                $actual->kind,
                $actual->label,
                $actual->figures,
                $actual->assumptionIds,
                $actual->engineVersion,
                $actualId,
                null,
            ),
        ];
    }
}
