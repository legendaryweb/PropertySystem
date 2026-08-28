<?php

namespace Tests\Integration\Loan;

use App\Models\TaxEntity;
use App\Models\TaxLoan;
use App\Models\TaxLoanMovement;
use App\Services\LoanForecastService;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\IntegrationTestCase;

/**
 * LoanForecastService → Eloquent → *_testing DB (K §11, M §2.2). Proves the
 * decimal-string principal and append-only movements map onto the pure engine.
 */
final class LoanForecastServiceTest extends IntegrationTestCase
{
    #[Test]
    public function it_maps_a_persisted_loan_and_movements_onto_the_engine(): void
    {
        $lender = TaxEntity::factory()->create(['type' => 'personal']);
        $borrower = TaxEntity::factory()->create(['type' => 'business']);

        $loan = TaxLoan::factory()->create([
            'lender_entity_id' => $lender->id,
            'borrower_entity_id' => $borrower->id,
            'principal' => '180000.00',
            'rate_bps' => 400,
            'capitalises_interest' => false,
            'start_date' => '2026-03-01',
        ]);

        TaxLoanMovement::factory()->create([
            'loan_id' => $loan->id,
            'type' => 'advance',
            'amount_cents' => 2_000_000, // R20,000
            'occurred_on' => '2026-06-01',
        ]);

        $service = app(LoanForecastService::class);
        $forecast = $service->forecast(
            $loan->fresh('movements'),
            new DateTimeImmutable('2027-02-28'),
        );

        // 180,000 + 20,000 advance — the decimal principal is parsed to cents.
        $this->assertSame(20_000_000, $forecast->finalBalanceCents);
        $this->assertCount(2, $forecast->segments);
        $this->assertSame(18_000_000, $forecast->segments[0]->balanceCents);
        $this->assertSame(20_000_000, $forecast->segments[1]->balanceCents);
    }
}
