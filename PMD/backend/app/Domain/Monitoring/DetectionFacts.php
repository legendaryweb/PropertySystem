<?php

namespace App\Domain\Monitoring;

use App\Domain\CashFlow\PropertyCashFlow;

/**
 * The thirteen L §13 detections. Every warning states the figures and the
 * threshold; projected figures are hedged in the wording.
 *
 * Nullable previous/threshold fields mean "this detection cannot be evaluated"
 * — the monitor must not invent a zero baseline.
 */
final readonly class DetectionFacts
{
    /**
     * @param  list<PropertyCashFlow>  $history  oldest first, excluding $current
     */
    public function __construct(
        public PropertyCashFlow $current,
        public int $contractualRentalCents,
        public int $arrearsToleranceCents,
        public int $cumulativeArrearsCents,
        public ?int $previousCumulativeArrearsCents,
        public int $categorySpendCents,
        public ?int $categoryBaselineCents,
        public ?int $expenseIncreaseMarginCents,
        public bool $specialLevyRaised,
        public bool $rateChanged,
        public bool $statementUnreconciled,
        public bool $unexpectedFinancingCost,
        public int $unexpectedFinancingCents,
        public int $vacancyDays,
        public int $previousVacancyDays,
        public ?int $vacancyAssumptionDays,
        public int $netYieldBps,
        public ?int $minimumNetYieldBps,
        public int $totalDebtCents,
        public ?int $previousTotalDebtCents,
        public bool $acquisitionThisPeriod,
        public int $monthsToCapacity,
        public ?int $previousMonthsToCapacity,
        public bool $staleInputs,
        public array $history,
    ) {}
}
