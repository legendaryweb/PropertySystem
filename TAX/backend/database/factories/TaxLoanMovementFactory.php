<?php

namespace Database\Factories;

use App\Models\TaxLoan;
use App\Models\TaxLoanMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaxLoanMovement>
 */
class TaxLoanMovementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'loan_id' => TaxLoan::factory(),
            'type' => 'advance',
            'amount_cents' => 100_000,
            'occurred_on' => '2026-06-01',
        ];
    }
}
