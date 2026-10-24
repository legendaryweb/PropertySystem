<?php

namespace App\Domain\Operations;

use DateTimeImmutable;

/**
 * Contractual rent in force on a date is the original lease rent, compounded
 * by the lease's annual escalation_bps on each anniversary, then superseded
 * by an explicit escalation whose effective date has arrived. Historical
 * months never inherit a later escalation (L §3.2).
 */
final class LeaseRentSchedule
{
    public const VERSION = '2';

    /**
     * @param  list<array{0: DateTimeImmutable, 1: int}>  $escalations
     */
    public function rentOn(
        int $originalCents,
        array $escalations,
        DateTimeImmutable $on,
        int $escalationBps = 0,
        ?DateTimeImmutable $startsOn = null,
        ?int $escalationMonth = null,
    ): int {
        $events = [];
        if ($escalationBps > 0 && $startsOn instanceof DateTimeImmutable) {
            for ($n = 1; $n < 80; $n++) {
                $anniversary = $startsOn->modify("+{$n} year");
                if ($escalationMonth !== null) {
                    $year = (int) $anniversary->format('Y');
                    $anniversary = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $escalationMonth));
                }
                if ($anniversary <= $startsOn) {
                    continue;
                }
                if ($anniversary > $on) {
                    break;
                }
                $events[] = [$anniversary, 'scheduled', 0];
            }
        }

        foreach ($escalations as [$effectiveOn, $cents]) {
            if ($effectiveOn <= $on) {
                $events[] = [$effectiveOn, 'explicit', $cents];
            }
        }

        usort($events, static function (array $a, array $b): int {
            $byDate = $a[0] <=> $b[0];
            if ($byDate !== 0) {
                return $byDate;
            }
            // Explicit new-rent rows win on the same calendar day.
            return ($a[1] === 'explicit' ? 1 : 0) <=> ($b[1] === 'explicit' ? 1 : 0);
        });

        $rent = $originalCents;
        foreach ($events as $event) {
            [, $kind, $cents] = $event;
            if ($kind === 'explicit') {
                $rent = $cents;

                continue;
            }


            $rent = intdiv($rent * (10_000 + $escalationBps), 10_000);
        }

        return $rent;
    }
}
