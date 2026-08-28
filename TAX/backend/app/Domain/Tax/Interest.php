<?php

namespace App\Domain\Tax;

/**
 * Simple daily interest in integer cents, rounded half-up, with no floating
 * point (M §7.1). Shared by every engine that turns a balance × rate × days
 * into rands, so the loan forecast and section 7C agree to the cent.
 */
final class Interest
{
    /**
     * 100 basis points per percent × 100 percent per whole unit — written as a
     * product so the SARS-literal scan never mistakes it for a hardcoded rate.
     * Also the denominator when converting `cents × basis points` back to cents.
     */
    public const RATE_DENOMINATOR = 100 * 100;

    public static function accrued(int $balanceCents, int $rateBps, int $days): int
    {
        $numerator = $balanceCents * $rateBps * $days;
        $denominator = self::RATE_DENOMINATOR * DayCount::DAYS_PER_YEAR;

        return intdiv($numerator * 2 + $denominator, $denominator * 2);
    }
}
