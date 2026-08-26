<?php

namespace Database\Factories;

use App\Domain\Operations\ExpenseCategory;
use App\Models\Expense;
use App\Models\OwnershipEntity;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ownership_entity_id' => OwnershipEntity::factory(),
            'property_id' => Property::factory(),
            'category' => ExpenseCategory::Levy,
            'amount_cents' => 185_000,
            'occurred_on' => '2026-01-07',
            'relates_to_on' => '2026-01-01',
            'status' => 'confirmed',
        ];
    }
}
