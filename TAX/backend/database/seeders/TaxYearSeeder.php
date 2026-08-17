<?php

namespace Database\Seeders;

use App\Models\TaxYear;
use Illuminate\Database\Seeder;

/**
 * Seeds the standard South African tax-year catalogue for individuals and
 * trusts (1 March → last day of February, K §14.4). Company tax years may
 * differ and are configured per profile, so only the default personal/trust
 * years live here.
 */
class TaxYearSeeder extends Seeder
{
    public function run(): void
    {
        $years = [
            ['label' => '2024/25', 'start_date' => '2024-03-01', 'end_date' => '2025-02-28'],
            ['label' => '2025/26', 'start_date' => '2025-03-01', 'end_date' => '2026-02-28'],
            ['label' => '2026/27', 'start_date' => '2026-03-01', 'end_date' => '2027-02-28'],
        ];

        foreach ($years as $year) {
            TaxYear::query()->updateOrCreate(['label' => $year['label']], $year);
        }
    }
}
