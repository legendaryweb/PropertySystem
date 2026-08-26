<?php

namespace App\Domain\Finance;

/**
 * Round-half-up integer division. Used for daily bond interest so unit tests
 * can pin exact cents without bcmath.
 */
final class Rounding
{
    public static function halfUp(int $numerator, int $denominator): int
    {
        if ($denominator <= 0) {
            throw new \InvalidArgumentException('Denominator must be positive.');
        }

        $negative = $numerator < 0;
        $n = abs($numerator);
        $q = intdiv($n, $denominator);
        $r = $n % $denominator;
        if ($r * 2 >= $denominator) {
            $q++;
        }

        return $negative ? -$q : $q;
    }
}
