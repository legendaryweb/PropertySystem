<?php

namespace Database\Factories;

use App\Models\Bond;
use App\Models\OwnershipEntity;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bond>
 */
class BondFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ownership_entity_id' => OwnershipEntity::factory(),
            'property_id' => Property::factory(),
            'bank' => 'Standard Bank',
            'account_number' => fake()->numerify('##########'),
            'original_principal_cents' => 120_000_000,
            'original_term_months' => 240,
            'payment_day' => 1,
            'scheduled_repayment_cents' => 1_321_301,
            'first_payment_on' => '2026-01-01',
            'rate_type' => 'variable',
        ];
    }
}
