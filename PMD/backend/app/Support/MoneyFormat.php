<?php

namespace App\Support;

final class MoneyFormat
{
    public static function decimal(?int $cents): ?string
    {
        if ($cents === null) {
            return null;
        }
        $sign = $cents < 0 ? '-' : '';
        $abs = abs($cents);

        return $sign.sprintf('%d.%02d', intdiv($abs, 100), $abs % 100);
    }
}
