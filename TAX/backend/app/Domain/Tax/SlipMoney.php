<?php

namespace App\Domain\Tax;

/**
 * Rand strings from a till slip → integer cents. No floating point.
 */
final class SlipMoney
{
    public static function randsToCents(string $raw): ?int
    {
        $value = strtoupper(trim($raw));
        $value = str_replace(['R', ' '], '', $value);
        if ($value === '') {
            return null;
        }
        if (preg_match('/^(\d+)[.,](\d{2})$/', $value, $match) !== 1) {
            if (preg_match('/^(\d+)$/', $value, $match) !== 1) {
                return null;
            }

            return (int) $match[1] * 100;
        }

        return ((int) $match[1] * 100) + (int) $match[2];
    }
}
