<?php

namespace Database\Factories;

use App\Models\TaxYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaxYear>
 */
class TaxYearFactory extends Factory
{
    /**
     * A monotonic sequence keeps `label` unique (the column is unique) without
     * relying on Faker's `unique()` provider, which would exhaust across a long
     * test run. Labels and dates are derived together so a year's period is
     * always internally consistent.
     */
    private static int $sequence = 2000;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startYear = ++self::$sequence;

        return [
            'label' => "{$startYear}/".substr((string) ($startYear + 1), -2),
            'start_date' => "{$startYear}-03-01",
            'end_date' => ($startYear + 1).'-02-28',
        ];
    }
}
