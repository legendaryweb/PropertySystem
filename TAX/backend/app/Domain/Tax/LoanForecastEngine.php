<?php

namespace App\Domain\Tax;

use DateTimeImmutable;

/**
 * Projects a shareholder/director loan balance forward and emits the
 * constant-balance segments the section 7C engine consumes (K §11.3).
 *
 * Rules encoded here:
 *   - Accrued-but-unpaid interest does not compound unless the loan agreement
 *     capitalises it; the flag is per loan, never a system default (K §11.2).
 *   - An advance increases principal and a repayment reduces it; the two are
 *     never netted (K §19.2).
 *   - Capitalisation adds the interest accrued since the last boundary to
 *     principal, and is applied before any movement on the same date.
 *
 * Pure PHP — no persistence, no clock. All dates are supplied.
 */
final class LoanForecastEngine
{
    /**
     * @return list<LoanForecastSegment>
     */
    public function forecast(LoanTerm $term): LoanForecast
    {
        $start = $term->startDate;
        $endExclusive = $term->endDate->modify('+1 day');
        $balance = $term->principalCents;

        // Dated events: signed balance delta, plus a capitalisation marker.
        // Movements strictly after start and before the (exclusive) end.
        /** @var array<string, array{delta: int, capitalise: bool}> $events */
        $events = [];
        foreach ($term->movements as $movement) {
            if ($movement->occurredOn <= $start || $movement->occurredOn >= $endExclusive) {
                continue;
            }

            $key = $movement->occurredOn->format('Y-m-d');
            $events[$key] ??= ['delta' => 0, 'capitalise' => false];
            $events[$key]['delta'] += $movement->signedCents();
        }

        if ($term->capitalisesInterest) {
            foreach ($this->capitalisationDates($term, $endExclusive) as $date) {
                $key = $date->format('Y-m-d');
                $events[$key] ??= ['delta' => 0, 'capitalise' => false];
                $events[$key]['capitalise'] = true;
            }
        }

        $boundaries = [$start->format('Y-m-d')];
        foreach (array_keys($events) as $key) {
            $boundaries[] = $key;
        }
        $boundaries[] = $endExclusive->format('Y-m-d');
        $boundaries = array_values(array_unique($boundaries));
        usort($boundaries, 'strcmp');

        $segments = [];
        $totalInterest = 0;
        $totalCapitalised = 0;
        $accruedSinceCapitalisation = 0;

        $count = count($boundaries);
        for ($i = 0; $i < $count - 1; $i++) {
            $from = new DateTimeImmutable($boundaries[$i]);
            $to = new DateTimeImmutable($boundaries[$i + 1]);
            $days = DayCount::days($from, $to);

            $interest = Interest::accrued($balance, $term->rateBps, $days);
            $segments[] = new LoanForecastSegment($from, $to, $balance, $interest);
            $totalInterest += $interest;
            $accruedSinceCapitalisation += $interest;

            $key = $to->format('Y-m-d');
            if (isset($events[$key])) {
                if ($events[$key]['capitalise']) {
                    $balance += $accruedSinceCapitalisation;
                    $totalCapitalised += $accruedSinceCapitalisation;
                    $accruedSinceCapitalisation = 0;
                }

                $balance += $events[$key]['delta'];
            }
        }

        return new LoanForecast($segments, $balance, $totalInterest, $totalCapitalised);
    }

    /**
     * Annual (or configured-interval) capitalisation boundaries within the
     * forecast window.
     *
     * @return list<DateTimeImmutable>
     */
    private function capitalisationDates(LoanTerm $term, DateTimeImmutable $endExclusive): array
    {
        $dates = [];
        $interval = "+{$term->capitalisationIntervalMonths} months";
        $date = $term->startDate->modify($interval);

        while ($date < $endExclusive) {
            $dates[] = $date;
            $date = $date->modify($interval);
        }

        return $dates;
    }
}
