<?php

namespace App\Domain\CashFlow;

/**
 * Vacancy is a dated empty-unit range; arrears are unpaid occupied rent (L §3.2).
 */
final readonly class OccupancySplit
{
    public function __construct(
        public int $vacancyDays,
        public int $daysInMonth,
        public int $vacancyCents,
        public int $occupiedContractualCents,
        public int $arrearsCents,
        public int $unrecoverableArrearsCents,
        public int $receivedCents,
    ) {}
}
