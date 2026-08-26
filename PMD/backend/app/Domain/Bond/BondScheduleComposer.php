<?php

namespace App\Domain\Bond;

use App\Domain\Finance\ValueLabel;
use DateInterval;
use DateTimeImmutable;

/**
 * Fills missing scheduled instalments so the amortisation engine can reconstruct
 * history and project the future (L §4.2). South African monthly charge is
 * applied on the last calendar day; an actual scheduled repayment in a month
 * replaces the projection for that month and is never duplicated.
 */
final class BondScheduleComposer
{
    public const VERSION = '1';

    public const MAX_PROJECTION_MONTHS = 600;

    public function __construct(private readonly BondAmortisationEngine $engine = new BondAmortisationEngine) {}

    /**
     * @param  list<BondRateChange>  $rates
     * @param  list<BondMovement>  $actualMovements
     * @return list<AmortisationPeriod>
     */
    public function schedule(
        int $openingPrincipalCents,
        DateTimeImmutable $firstPaymentOn,
        DateTimeImmutable $through,
        int $scheduledRepaymentCents,
        array $rates,
        array $actualMovements,
        ?DateTimeImmutable $lastStatementOn = null,
    ): array {
        $movements = $this->withProjectedInstalments(
            $firstPaymentOn,
            $through,
            $scheduledRepaymentCents,
            $actualMovements,
        );
        $periods = $this->engine->schedule(
            $openingPrincipalCents,
            $firstPaymentOn,
            $through,
            $rates,
            $movements,
            ValueLabel::Actual,
        );

        return array_map(
            fn (AmortisationPeriod $period): AmortisationPeriod => $period->withLabel(
                $this->labelFor($period, $actualMovements, $lastStatementOn),
            ),
            $periods,
        );
    }

    /**
     * Months from $asAt (inclusive of the in-progress month) until the balance
     * is cleared, under projected instalments. Extra capital shortens this.
     *
     * @param  list<BondRateChange>  $rates
     * @param  list<BondMovement>  $actualMovements
     */
    public function remainingMonths(
        int $openingPrincipalCents,
        DateTimeImmutable $firstPaymentOn,
        DateTimeImmutable $asAt,
        int $scheduledRepaymentCents,
        array $rates,
        array $actualMovements,
        ?DateTimeImmutable $lastStatementOn = null,
    ): int {
        $horizon = $firstPaymentOn
            ->modify('+'.(self::MAX_PROJECTION_MONTHS - 1).' months')
            ->modify('last day of this month');
        $periods = $this->schedule(
            $openingPrincipalCents,
            $firstPaymentOn,
            $horizon,
            $scheduledRepaymentCents,
            $rates,
            $actualMovements,
            $lastStatementOn,
        );
        $asAtDay = $asAt->setTime(0, 0);
        $remaining = 0;
        $previousClosing = $openingPrincipalCents;
        foreach ($periods as $period) {
            if ($period->periodEnd < $asAtDay) {
                $previousClosing = $period->closingCents;

                continue;
            }
            if ($period->openingCents <= 0) {
                break;
            }
            $remaining++;
            if ($period->closingCents <= 0) {
                break;
            }
            if ($period->closingCents >= $previousClosing && $period->additionalCapitalCents === 0 && $period->advancesCents === 0) {
                break;
            }
            $previousClosing = $period->closingCents;
        }

        return $remaining;
    }

    /**
     * @param  list<BondMovement>  $actualMovements
     * @return list<BondMovement>
     */
    public function withProjectedInstalments(
        DateTimeImmutable $firstPaymentOn,
        DateTimeImmutable $through,
        int $scheduledRepaymentCents,
        array $actualMovements,
    ): array {
        if ($scheduledRepaymentCents <= 0) {
            return $actualMovements;
        }

        $covered = [];
        foreach ($actualMovements as $movement) {
            if ($movement->type === BondMovementType::ScheduledRepayment) {
                $covered[$movement->occurredOn->format('Y-m')] = true;
            }
        }

        $projected = $actualMovements;
        $cursor = $firstPaymentOn->modify('first day of this month');
        $end = $through->setTime(0, 0);
        $months = 0;
        while ($cursor <= $end && $months < self::MAX_PROJECTION_MONTHS) {
            $key = $cursor->format('Y-m');
            $instalmentOn = $cursor->modify('last day of this month');
            if ($instalmentOn >= $firstPaymentOn && $instalmentOn <= $end && ! isset($covered[$key])) {
                $projected[] = new BondMovement(
                    $instalmentOn,
                    BondMovementType::ScheduledRepayment,
                    $scheduledRepaymentCents,
                );
            }
            $cursor = $cursor->add(new DateInterval('P1M'));
            $months++;
        }

        return $projected;
    }

    /**
     * @param  list<BondMovement>  $actualMovements
     */
    private function labelFor(
        AmortisationPeriod $period,
        array $actualMovements,
        ?DateTimeImmutable $lastStatementOn,
    ): ValueLabel {
        if ($lastStatementOn !== null && $period->periodEnd <= $lastStatementOn) {
            return ValueLabel::Actual;
        }
        $month = $period->periodStart->format('Y-m');
        foreach ($actualMovements as $movement) {
            if (
                $movement->type === BondMovementType::ScheduledRepayment
                && $movement->occurredOn->format('Y-m') === $month
            ) {
                return ValueLabel::Actual;
            }
        }

        return ValueLabel::Projected;
    }
}
