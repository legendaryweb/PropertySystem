<?php

namespace App\Domain\Bond;

final class BondReconciliationService
{
    public function compare(int $scheduleClosingCents, int $statementClosingCents): ?ReconciliationItem
    {
        $difference = $statementClosingCents - $scheduleClosingCents;
        if ($difference === 0) {
            return null;
        }

        return new ReconciliationItem(
            scheduleClosingCents: $scheduleClosingCents,
            statementClosingCents: $statementClosingCents,
            differenceCents: $difference,
            message: 'Bond statement closing balance disagrees with the reconstructed schedule. The statement is authoritative for the balance; the schedule remains authoritative for the interest/capital split.',
        );
    }
}
