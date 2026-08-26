<?php

namespace App\Domain\CashFlow;

use App\Domain\Finance\Rounding;
use DateTimeImmutable;

/**
 * Splits contractual rent into vacancy (empty days) and arrears (unpaid occupied days).
 * Vacancy is never inferred from missing receipts (L §3.2).
 */
final class OccupancyEngine
{
    public const VERSION = '1';

    /**
     * Inclusive calendar-day union of vacancy ranges overlapping the month.
     *
     * @param  list<array{0: DateTimeImmutable, 1: DateTimeImmutable|null}>  $vacancies
     */
    public function vacancyDays(DateTimeImmutable $monthStart, DateTimeImmutable $monthEnd, array $vacancies): int
    {
        $days = 0;
        $cursor = $monthStart->setTime(0, 0);
        $end = $monthEnd->setTime(0, 0);
        while ($cursor <= $end) {
            foreach ($vacancies as [$from, $until]) {
                $rangeEnd = $until ?? $end;
                if ($cursor >= $from->setTime(0, 0) && $cursor <= $rangeEnd->setTime(0, 0)) {
                    $days++;
                    break;
                }
            }
            $cursor = $cursor->modify('+1 day');
        }

        return $days;
    }

    public function split(
        int $contractualCents,
        int $receivedCents,
        int $vacancyDays,
        int $daysInMonth,
        int $writtenOffCents = 0,
    ): OccupancySplit {
        if ($daysInMonth <= 0) {
            throw new \InvalidArgumentException('A month must contain at least one day.');
        }
        if ($vacancyDays < 0 || $vacancyDays > $daysInMonth) {
            throw new \InvalidArgumentException('Vacancy days cannot exceed the month.');
        }
        if ($writtenOffCents < 0) {
            throw new \InvalidArgumentException('A write-off cannot be negative.');
        }

        $vacancyCents = 0;
        if ($vacancyDays >= $daysInMonth) {
            $vacancyCents = $contractualCents;
        } elseif ($vacancyDays > 0) {
            $vacancyCents = Rounding::halfUp($contractualCents * $vacancyDays, $daysInMonth);
        }

        $occupied = $contractualCents - $vacancyCents;
        $arrears = max(0, $occupied - $receivedCents);
        $unrecoverable = min($arrears, $writtenOffCents);

        return new OccupancySplit(
            vacancyDays: $vacancyDays,
            daysInMonth: $daysInMonth,
            vacancyCents: $vacancyCents,
            occupiedContractualCents: $occupied,
            arrearsCents: $arrears,
            unrecoverableArrearsCents: $unrecoverable,
            receivedCents: $receivedCents,
        );
    }
}
