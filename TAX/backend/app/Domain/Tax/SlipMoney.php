<?php

namespace App\Domain\Tax;

/**
 * Rand strings from a till slip → integer cents. No floating point.
 */
final class SlipMoney
{
    public static function randsToCents(string $raw): ?int
    {
        return ZaParse::moneyToCents($raw);
    }
}
