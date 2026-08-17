<?php

namespace Tests\Functional\Api;

use App\Models\TaxYear;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

/**
 * Phase 6.1 — the tax-year catalogue (K §14.4) is shared reference data with
 * real 1 March → last-day-of-February dates, exposed read-only.
 */
class TaxYearTest extends FunctionalTestCase
{
    #[Test]
    public function the_year_catalogue_lists_real_period_dates(): void
    {
        Sanctum::actingAs(User::factory()->create());

        TaxYear::factory()->create([
            'label' => '2026/27',
            'start_date' => '2026-03-01',
            'end_date' => '2027-02-28',
        ]);

        $this->getJson('/api/v1/tax-years')
            ->assertOk()
            ->assertJsonPath('data.0.label', '2026/27')
            ->assertJsonPath('data.0.start_date', '2026-03-01')
            ->assertJsonPath('data.0.end_date', '2027-02-28');
    }

    #[Test]
    public function a_single_year_is_readable(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $year = TaxYear::factory()->create(['label' => '2024/25']);

        $this->getJson("/api/v1/tax-years/{$year->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $year->id)
            ->assertJsonPath('data.label', '2024/25');
    }
}
