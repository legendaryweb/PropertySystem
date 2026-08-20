<?php

namespace App\Domain\Tax;

use InvalidArgumentException;

/**
 * Integer-cent money conversion with no floating point (M §7.1). Decimal
 * rand strings ("180000.00") become integer cents; integer cents become
 * decimal strings, so Laravel's `decimal` cast never meets `toFixed` with a
 * float.
 */
final class Money
{
    /**
     * "180000.00" → 18_000_000. Refuses more than 2 decimal places rather
     * than silently rounding.
     */
    public static function toCents(string $decimal): int
    {
        $negative = str_starts_with($decimal, '-');
        $value = ltrim($decimal, '-');

        $parts = explode('.', $value, 2);
        $whole = $parts[0] !== '' ? $parts[0] : '0';
        $fraction = $parts[1] ?? '';

        if (! preg_match('/^\d+$/', $whole) || ! preg_match('/^\d*$/', $fraction)) {
            throw new InvalidArgumentException("Money '{$decimal}' is not a decimal string.");
        }

        if (strlen($fraction) > 2) {
            throw new InvalidArgumentException("Money '{$decimal}' has more than 2 decimal places.");
        }

        $fraction = str_pad($fraction, 2, '0');
        $cents = ((int) $whole * 100) + (int) $fraction;

        return $negative ? -$cents : $cents;
    }

    /**
     * 18_000_000 → "180000.00".
     */
    public static function toDecimal(int $cents): string
    {
        $negative = $cents < 0;
        $abs = abs($cents);
        $whole = intdiv($abs, 100);
        $fraction = str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);

        return ($negative ? '-' : '').$whole.'.'.$fraction;
    }

    /**
     * 13_500_000 → "135,000.00" — human-readable rands with a thousands
     * separator, for wording only (never for arithmetic).
     */
    public static function formatted(int $cents): string
    {
        return number_format($cents / 100, 2, '.', ',');
    }
}
