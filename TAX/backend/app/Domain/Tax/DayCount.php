<?php

namespace App\Domain\Tax;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Shared day-counting for the tax engines (K §6.4, §11.3).
 *
 * Interest is simple daily interest on a 365-day year. A 365-day year is the
 * SARS "per day" convention used for official-rate proration; the worked
 * examples in K §6.5 reproduce exactly under it.
 */
final class DayCount
{
    public const DAYS_PER_YEAR = 365;

    /**
     * Number of days in the half-open interval `[from, to)`.
     */
    public static function days(DateTimeImmutable $from, DateTimeImmutable $to): int
    {
        if ($to <= $from) {
            throw new InvalidArgumentException('Day count interval must be non-empty.');
        }

        return (int) $from->diff($to)->days;
    }
}
