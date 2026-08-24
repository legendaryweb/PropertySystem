<?php

namespace Database\Factories;

use App\Domain\Tax\LineDirection;
use App\Domain\Tax\LineProvenance;
use App\Domain\Tax\LineStatus;
use App\Models\TaxLineItem;
use App\Models\TaxProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaxLineItem>
 */
class TaxLineItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tax_profile_id' => TaxProfile::factory(),
            'code' => 'EMPLOYMENT',
            'direction' => LineDirection::Inflow,
            'amount_cents' => 10_000_000,
            'occurred_on' => '2026-06-01',
            'status' => LineStatus::Confirmed,
            'provenance' => LineProvenance::Human,
        ];
    }
}
