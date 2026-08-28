<?php

namespace Database\Factories;

use App\Models\TaxEntity;
use App\Models\TaxLoan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaxLoan>
 */
class TaxLoanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lender_entity_id' => TaxEntity::factory(),
            'borrower_entity_id' => TaxEntity::factory(),
            'principal' => '180000.00',
            'rate_bps' => 400,
            'accrual_frequency' => 'annual',
            'payment_frequency' => 'annual',
            'interest_paid_cents' => 0,
            'interest_unpaid_cents' => 0,
            'capitalises_interest' => false,
            'start_date' => '2026-03-01',
            'maturity' => null,
        ];
    }
}
