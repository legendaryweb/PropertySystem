<?php

namespace App\Services;

use App\Domain\Tax\LoanForecast;
use App\Domain\Tax\LoanForecastEngine;
use App\Domain\Tax\LoanMovement;
use App\Domain\Tax\Money;
use App\Domain\Tax\LoanTerm;
use App\Models\TaxLoan;
use DateTimeImmutable;

/**
 * Maps a persisted loan and its append-only movements onto the pure
 * `LoanForecastEngine` (K §11.3). The only glue between the Eloquent model
 * and the domain — no arithmetic lives here.
 */
final class LoanForecastService
{
    public function __construct(private readonly LoanForecastEngine $engine)
    {
    }

    public function forecast(TaxLoan $loan, DateTimeImmutable $endDate): LoanForecast
    {
        $movements = $loan->movements()
            ->orderBy('occurred_on')
            ->get()
            ->map(static fn ($m): LoanMovement => new LoanMovement(
                DateTimeImmutable::createFromInterface($m->occurred_on->toDateTime()),
                $m->type,
                $m->amount_cents,
            ))
            ->all();

        $term = new LoanTerm(
            principalCents: Money::toCents($loan->principal),
            rateBps: $loan->rate_bps,
            startDate: DateTimeImmutable::createFromInterface($loan->start_date->toDateTime()),
            endDate: $endDate,
            movements: $movements,
            capitalisesInterest: $loan->capitalises_interest,
        );

        return $this->engine->forecast($term);
    }
}
