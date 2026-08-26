<?php

namespace App\Domain\Bond;

/**
 * L-Q1: the statement is authoritative for the closing balance; the schedule
 * remains authoritative for the interest/capital split. A disagreement is
 * always a reconciliation item — never silently absorbed.
 */
final readonly class ReconciliationItem
{
    public function __construct(
        public int $scheduleClosingCents,
        public int $statementClosingCents,
        public int $differenceCents,
        public string $message,
    ) {}
}
