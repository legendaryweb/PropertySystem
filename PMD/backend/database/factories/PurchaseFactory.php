<?php

namespace Database\Factories;

use App\Models\OwnershipEntity;
use App\Models\Property;
use App\Models\Purchase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Purchase>
 */
class PurchaseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ownership_entity_id' => OwnershipEntity::factory(),
            'property_id' => Property::factory(),
            'purchase_price_cents' => 105_000_000,
            'deposit_cents' => 21_000_000,
            'bond_funded_cents' => 84_000_000,
            'purchased_on' => '2025-03-01',
        ];
    }
}
