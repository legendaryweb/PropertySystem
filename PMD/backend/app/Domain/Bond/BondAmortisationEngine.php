<?php

namespace App\Domain\Bond;

use App\Domain\Finance\Rounding;
use App\Domain\Finance\ValueLabel;
use DateInterval;
use DateTimeImmutable;

/**
 * Reconstructs and projects a South African amortising bond (L §4.2).
 *
 * Interest accrues daily (actual/365) and is charged per calendar month.
 * A period that spans a rate change is split at the change date; monthly
 * interest is the sum of the rounded segments, never an annual approximation.
 *
 * Movements apply after interest for their calendar day: a 31 January
 * instalment is applied after 31 days of January interest.
 *
 * Version 1 of the engine. Stored calculations record this version.
 */
final class BondAmortisationEngine
{
    public const VERSION = '1';

    private const INTEREST_DENOMINATOR = 365 * 10_000;

    /**
     * @param  list<BondRateChange>  $rateChanges  at least one row covering $from
     * @param  list<BondMovement>  $movements
     * @return list<AmortisationPeriod>
     */
    public function schedule(
        int $openingPrincipalCents,
        DateTimeImmutable $from,
        DateTimeImmutable $through,
        array $rateChanges,
        array $movements,
        ValueLabel $label,
    ): array {
        if ($openingPrincipalCents < 0) {
            throw new \InvalidArgumentException('Opening principal cannot be negative.');
        }
        if ($rateChanges === []) {
            throw new \InvalidArgumentException('At least one rate change is required.');
        }

        $rates = $this->sortedRates($rateChanges);
        $byDay = $this->indexMovements($movements);

        $cursor = $from->setTime(0, 0);
        $end = $through->setTime(0, 0);
        $balance = $openingPrincipalCents;
        $periods = [];

        while ($cursor <= $end) {
            $monthEnd = $cursor->modify('last day of this month');
            if ($monthEnd > $end) {
                $monthEnd = $end;
            }

            $period = $this->month(
                $balance,
                $cursor,
                $monthEnd,
                $rates,
                $byDay,
                $label,
            );
            $periods[] = $period;
            $balance = $period->closingCents;
            $cursor = $monthEnd->add(new DateInterval('P1D'));
        }

        return $periods;
    }

    /**
     * @param  list<BondRateChange>  $rates
     * @param  array<string, list<BondMovement>>  $byDay
     */
    private function month(
        int $opening,
        DateTimeImmutable $start,
        DateTimeImmutable $end,
        array $rates,
        array $byDay,
        ValueLabel $label,
    ): AmortisationPeriod {
        $afterEnd = $end->add(new DateInterval('P1D'));
        $boundaries = [$start->format('Y-m-d'), $afterEnd->format('Y-m-d')];

        foreach ($rates as $change) {
            $d = $change->effectiveOn->format('Y-m-d');
            if ($d > $start->format('Y-m-d') && $d < $afterEnd->format('Y-m-d')) {
                $boundaries[] = $d;
            }
        }
        foreach (array_keys($byDay) as $d) {
            $applyAfter = (new DateTimeImmutable($d))->add(new DateInterval('P1D'))->format('Y-m-d');
            if ($applyAfter > $start->format('Y-m-d') && $applyAfter < $afterEnd->format('Y-m-d')) {
                $boundaries[] = $applyAfter;
            }
        }
        $boundaries = array_values(array_unique($boundaries));
        sort($boundaries);

        $balance = $opening;
        $interest = 0;
        $scheduled = 0;
        $additional = 0;
        $advances = 0;
        $closingRate = $this->rateOn($start, $rates);

        $count = count($boundaries);
        for ($i = 0; $i < $count - 1; $i++) {
            $segStart = new DateTimeImmutable($boundaries[$i]);
            $segEnd = new DateTimeImmutable($boundaries[$i + 1]);
            $days = (int) $segStart->diff($segEnd)->format('%a');
            $rateBps = $this->rateOn($segStart, $rates);
            $closingRate = $rateBps;

            if ($days > 0 && $balance > 0) {
                $interest += Rounding::halfUp($balance * $rateBps * $days, self::INTEREST_DENOMINATOR);
            }

            $movementDay = $segEnd->sub(new DateInterval('P1D'))->format('Y-m-d');
            if ($movementDay >= $start->format('Y-m-d') && $movementDay <= $end->format('Y-m-d') && isset($byDay[$movementDay])) {
                foreach ($byDay[$movementDay] as $movement) {
                    match ($movement->type) {
                        BondMovementType::ScheduledRepayment => $scheduled += $movement->amountCents,
                        BondMovementType::AdditionalRepayment => $additional += $movement->amountCents,
                        BondMovementType::Advance, BondMovementType::CapitalisedCost => $advances += $movement->amountCents,
                        BondMovementType::Fee, BondMovementType::Penalty => null,
                    };
                    if (in_array($movement->type, [BondMovementType::Advance, BondMovementType::CapitalisedCost], true)) {
                        $balance += $movement->amountCents;
                    } elseif ($movement->type->changesPrincipal()) {
                        $balance -= $movement->amountCents;
                    }
                }
            }
        }

        $totalPayment = $scheduled + $additional;
        $capitalFromScheduled = max(0, $scheduled - $interest);

        $closing = $opening + $interest + $advances - $totalPayment;
        if ($closing < 0) {
            $closing = 0;
        }

        return new AmortisationPeriod(
            periodStart: $start,
            periodEnd: $end,
            openingCents: $opening,
            interestCents: $interest,
            scheduledRepaymentCents: $scheduled,
            capitalCents: $capitalFromScheduled,
            additionalCapitalCents: $additional,
            advancesCents: $advances,
            totalPaymentCents: $totalPayment,
            closingCents: $closing,
            label: $label,
            rateBpsClosing: $closingRate,
        );
    }

    /**
     * @param  list<BondRateChange>  $rates
     * @return list<BondRateChange>
     */
    private function sortedRates(array $rates): array
    {
        usort($rates, static fn (BondRateChange $a, BondRateChange $b): int => $a->effectiveOn <=> $b->effectiveOn);

        return $rates;
    }

    /**
     * @param  list<BondMovement>  $movements
     * @return array<string, list<BondMovement>>
     */
    private function indexMovements(array $movements): array
    {
        $byDay = [];
        foreach ($movements as $movement) {
            if (! $movement->type->changesPrincipal()) {
                continue;
            }
            $byDay[$movement->occurredOn->format('Y-m-d')][] = $movement;
        }

        return $byDay;
    }

    /**
     * @param  list<BondRateChange>  $rates
     */
    private function rateOn(DateTimeImmutable $day, array $rates): int
    {
        $applied = null;
        foreach ($rates as $change) {
            if ($change->effectiveOn <= $day) {
                $applied = $change;
            }
        }
        if ($applied === null) {
            throw new \InvalidArgumentException('No bond rate applies on '.$day->format('Y-m-d').'.');
        }

        return $applied->rateBps;
    }
}
