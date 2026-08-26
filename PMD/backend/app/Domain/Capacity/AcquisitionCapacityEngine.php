<?php

namespace App\Domain\Capacity;

use App\Domain\Finance\ValueLabel;

final class AcquisitionCapacityEngine
{
    public const VERSION = '1';

    /**
     * Capital-accumulation projection only — never claims bank approval (L §9.3).
     *
     * @param  list<string>  $assumptionIds
     */
    public function project(
        int $availableCashCents,
        int $protectedReserveCents,
        int $requiredCapitalCents,
        int $monthlyAccumulationCents,
        array $assumptionIds,
    ): AcquisitionCapacity {
        $usable = max(0, $availableCashCents - $protectedReserveCents);
        $gap = max(0, $requiredCapitalCents - $usable);

        if ($gap === 0) {
            $months = 0;
        } elseif ($monthlyAccumulationCents <= 0) {
            $months = 9999;
        } else {
            $months = intdiv($gap + $monthlyAccumulationCents - 1, $monthlyAccumulationCents);
        }

        return new AcquisitionCapacity(
            availableCapitalCents: $usable,
            requiredCapitalCents: $requiredCapitalCents,
            monthlyAccumulationCents: $monthlyAccumulationCents,
            protectedReserveCents: $protectedReserveCents,
            monthsToCapacity: $months,
            label: ValueLabel::Projected,
            assumptionIds: $assumptionIds,
            wording: "PROJECTED acquisition capacity is {$months} months on the named assumptions. This is capital accumulation, not bank approval.",
        );
    }
}
