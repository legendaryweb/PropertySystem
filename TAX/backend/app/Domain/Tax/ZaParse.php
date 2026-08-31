<?php

namespace App\Domain\Tax;

/**
 * en-ZA UAT parsers. Humans type `9500,00` meaning R9 500.00, `11.50`
 * meaning 11.50%, and `20` meaning 20 years. Commas are never stripped
 * blindly — that stored 9500,00 as R950 000.
 */
final class ZaParse
{
    public static function moneyToCents(mixed $raw): ?int
    {
        return self::toScaled2($raw);
    }

    /**
     * Humans type percent (11 or 11.50), stored as basis points (1100 / 1150).
     * Values above 100% are refused so a leftover "1150 means 11.50%" habit
     * cannot silently store 1150%.
     */
    public static function percentToBps(mixed $raw): ?int
    {
        $scaled = self::toScaled2($raw);
        if ($scaled === null) {
            return null;
        }
        if ($scaled > 100 * 100 || $scaled < -100 * 100) {
            return null;
        }

        return $scaled;
    }

    /**
     * Humans type 20 meaning 20 years. Values above 50 are already months.
     */
    public static function bondTermToMonths(mixed $raw): ?int
    {
        $scaled = self::toScaled2($raw);
        if ($scaled === null || $scaled <= 0) {
            return null;
        }
        if ($scaled <= 50 * 100) {
            return intdiv($scaled * 12 + 50, 100);
        }

        return intdiv($scaled + 50, 100);
    }

    /**
     * Parse a human number to an integer scaled by 100 (two fraction digits).
     * "11,50" → 1150; "9500,00" → 950000; "1 250 000" → 125000000.
     */
    public static function toScaled2(mixed $raw): ?int
    {
        if ($raw === null) {
            return null;
        }
        if (is_int($raw)) {
            return $raw * 100;
        }
        if (is_float($raw)) {
            return null;
        }
        $text = trim((string) $raw);
        if ($text === '') {
            return null;
        }

        $s = preg_replace('/[\x{00A0}\x{202F}\x{2007}\x{2009}\s]/u', '', $text) ?? $text;
        $s = preg_replace('/^[Rr]/', '', $s) ?? $s;
        if ($s === '' || $s === '-' || $s === '+') {
            return null;
        }

        $sign = 1;
        if (str_starts_with($s, '-')) {
            $sign = -1;
            $s = substr($s, 1);
        } elseif (str_starts_with($s, '+')) {
            $s = substr($s, 1);
        }
        $s = rtrim($s, '%');
        if ($s === '') {
            return null;
        }

        $lastComma = strrpos($s, ',');
        $lastDot = strrpos($s, '.');
        $lastSep = max($lastComma === false ? -1 : $lastComma, $lastDot === false ? -1 : $lastDot);

        $decimalSep = null;
        if ($lastSep >= 0) {
            $fraction = substr($s, $lastSep + 1);
            if (preg_match('/^\d{1,2}$/', $fraction) === 1) {
                $decimalSep = $s[$lastSep];
            }
        }

        if ($decimalSep !== null) {
            $idx = (int) strrpos($s, $decimalSep);
            $whole = str_replace([',', '.'], '', substr($s, 0, $idx));
            $digits = substr($s, $idx + 1);
            $frac = strlen($digits) === 1 ? $digits.'0' : $digits;
        } else {
            $whole = str_replace([',', '.'], '', $s);
            $frac = '00';
        }

        if ($whole === '') {
            $whole = '0';
        }
        if (preg_match('/^\d+$/', $whole) !== 1 || preg_match('/^\d{2}$/', $frac) !== 1) {
            return null;
        }

        return $sign * (((int) $whole * 100) + (int) $frac);
    }
}
