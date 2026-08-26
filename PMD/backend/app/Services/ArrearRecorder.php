<?php

namespace App\Services;

use App\Domain\CashFlow\OccupancySplit;
use App\Models\Arrear;
use App\Models\Lease;
use DateTimeImmutable;

final class ArrearRecorder
{
    public function record(Lease $lease, DateTimeImmutable $month, OccupancySplit $split, int $contractualCents): void
    {
        $period = $month->modify('first day of this month')->format('Y-m-d');
        $existing = Arrear::query()->where('lease_id', $lease->id)->whereDate('period_on', $period)->first();
        Arrear::query()->updateOrCreate(
            [
                'lease_id' => $lease->id,
                'period_on' => $period,
            ],
            [
                'ownership_entity_id' => $lease->ownership_entity_id,
                'contractual_cents' => $contractualCents,
                'received_cents' => $split->receivedCents,
                'amount_cents' => $split->arrearsCents,
                'written_off_cents' => $existing instanceof Arrear
                    ? (int) $existing->written_off_cents
                    : $split->unrecoverableArrearsCents,
            ],
        );
    }
}
