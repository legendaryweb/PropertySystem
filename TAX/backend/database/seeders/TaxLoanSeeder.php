<?php

namespace Database\Seeders;

use App\Models\TaxEntity;
use App\Models\TaxLoan;
use Illuminate\Database\Seeder;

/**
 * Seeds the K §20.3 loans: Darren → Buckley Dynasty Investments.
 *
 *   Loan 1: R1,320,000 @ 0% from December 2024 (La Raigne funding).
 *   Loan 2: R180,000   @ 4% from August 2026 (Villa Sole funding).
 *
 * Entry into the system implies nothing about compliance (K §20.3): neither
 * loan is marked section 7C-compliant by the seeder.
 *
 * Idempotent by (lender, borrower, principal, start_date).
 */
class TaxLoanSeeder extends Seeder
{
    public function run(): void
    {
        $darren = TaxEntity::query()->where('name', 'Darren Buckley')->first();
        $bdi = TaxEntity::query()->where('name', 'Buckley Dynasty Investments (Pty) Ltd')->first();

        if ($darren === null || $bdi === null) {
            return;
        }

        $this->loan($darren, $bdi, '1320000.00', 0, '2024-12-01', 'Property investment / La Raigne funding');
        $this->loan($darren, $bdi, '180000.00', 400, '2026-08-01', 'Villa Sole / property funding');
    }

    private function loan(
        TaxEntity $lender,
        TaxEntity $borrower,
        string $principal,
        int $rateBps,
        string $startDate,
        string $notes,
    ): void {
        TaxLoan::query()->firstOrCreate(
            [
                'lender_entity_id' => $lender->id,
                'borrower_entity_id' => $borrower->id,
                'principal' => $principal,
                'start_date' => $startDate,
            ],
            [
                'rate_bps' => $rateBps,
                'accrual_frequency' => 'annual',
                'payment_frequency' => 'none',
                'interest_paid_cents' => 0,
                'interest_unpaid_cents' => 0,
                'capitalises_interest' => false,
                'notes' => $notes,
            ],
        );
    }
}
