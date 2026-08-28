<?php

namespace App\Services;

use App\Domain\Bond\AmortisationPeriod;
use App\Domain\Bond\BondMovement as DomainMovement;
use App\Domain\Bond\BondMovementType;
use App\Domain\Bond\BondRateChange as DomainRate;
use App\Domain\Bond\BondScheduleComposer;
use App\Models\Bond;
use App\Models\BondMovement;
use App\Models\BondRateChange;
use App\Models\BondStatement;
use App\Support\Dates;
use DateTimeImmutable;

final class BondScheduleService
{
    public function __construct(private readonly BondScheduleComposer $composer = new BondScheduleComposer) {}

    /**
     * @return list<AmortisationPeriod>
     */
    public function forBond(Bond $bond, DateTimeImmutable $through, int $rateDeltaBps = 0): array
    {
        $bond->loadMissing(['rateChanges', 'movements', 'statements']);

        return $this->composer->schedule(
            (int) $bond->original_principal_cents,
            Dates::immutable($bond->first_payment_on),
            $through,
            (int) $bond->scheduled_repayment_cents,
            $this->rates($bond, $rateDeltaBps),
            $this->movements($bond),
            $this->lastStatementOn($bond),
        );
    }

    public function remainingMonths(Bond $bond, DateTimeImmutable $asAt, int $rateDeltaBps = 0): int
    {
        $bond->loadMissing(['rateChanges', 'movements', 'statements']);

        return $this->composer->remainingMonths(
            (int) $bond->original_principal_cents,
            Dates::immutable($bond->first_payment_on),
            $asAt,
            (int) $bond->scheduled_repayment_cents,
            $this->rates($bond, $rateDeltaBps),
            $this->movements($bond),
            $this->lastStatementOn($bond),
        );
    }

    /**
     * @return list<DomainRate>
     */
    private function rates(Bond $bond, int $rateDeltaBps): array
    {
        return $bond->rateChanges->map(fn (BondRateChange $row) => new DomainRate(
            Dates::immutable($row->effective_on),
            max(0, (int) $row->rate_bps + $rateDeltaBps),
        ))->all();
    }

    /**
     * @return list<DomainMovement>
     */
    private function movements(Bond $bond): array
    {
        return $bond->movements->map(fn (BondMovement $row) => new DomainMovement(
            Dates::immutable($row->occurred_on),
            BondMovementType::from($row->type),
            (int) $row->amount_cents,
        ))->all();
    }

    private function lastStatementOn(Bond $bond): ?DateTimeImmutable
    {
        $latest = $bond->statements->sortByDesc(fn (BondStatement $row) => Dates::iso($row->statement_on))->first();

        return $latest instanceof BondStatement ? Dates::immutable($latest->statement_on) : null;
    }
}
