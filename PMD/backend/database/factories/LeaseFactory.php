<?php

namespace Database\Factories;

use App\Models\Lease;
use App\Models\OwnershipEntity;
use App\Models\Property;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lease>
 */
class LeaseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ownership_entity_id' => OwnershipEntity::factory(),
            'property_id' => Property::factory(),
            'tenant_id' => Tenant::factory(),
            'contractual_rent_cents' => 950_000,
            'escalation_bps' => 0,
            'starts_on' => '2025-03-01',
            'deposit_cents' => 1_900_000,
        ];
    }
}
