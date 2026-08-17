<?php

namespace Database\Factories;

use App\Models\TaxEntity;
use App\Models\TaxProfile;
use App\Models\TaxYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaxProfile>
 */
class TaxProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tax_entity_id' => TaxEntity::factory(),
            'tax_year_id' => TaxYear::factory(),
            'is_open' => true,
        ];
    }
}
