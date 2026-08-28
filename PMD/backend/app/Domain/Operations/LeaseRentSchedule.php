<?php

namespace App\Domain\Operations;

use DateTimeImmutable;

/**
 * Contractual rent in force on a date is the original lease rent, superseded
 * only by an escalation whose effective date has arrived. Historical months
 * never inherit a later escalation (L §3.2).
 */
final class LeaseRentSchedule
{
    public const VERSION = '1';

    /**
     * @param  list<array{0: DateTimeImmutable, 1: int}>  $escalations
     */
    public function rentOn(int $originalCents, array $escalations, DateTimeImmutable $on): int
    {
        $rent = $originalCents;
        $rows = $escalations;
        usort($rows, static fn (array $a, array $b): int => $a[0] <=> $b[0]);
        foreach ($rows as [$effectiveOn, $cents]) {
            if ($effectiveOn <= $on) {
                $rent = $cents;
            }
        }

        return $rent;
    }
}
