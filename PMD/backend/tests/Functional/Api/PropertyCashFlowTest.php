<?php

namespace Tests\Functional\Api;

use App\Models\Bond;
use App\Models\BondMovement;
use App\Models\BondRateChange;
use App\Models\Expense;
use App\Models\Lease;
use App\Models\Property;
use App\Models\Purchase;
use App\Models\RentalReceipt;
use App\Models\Tenant;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\FunctionalTestCase;
use Tests\Support\MoneyAssertions;

/**
 * Exit-gate cash flow: a captured property with purchase, bond, lease and
 * January expenses, asserted to the independently computed January vector.
 */
class PropertyCashFlowTest extends FunctionalTestCase
{
    use CreatesGrantedEntity;
    use MoneyAssertions;

    #[Test]
    public function january_cash_flow_matches_the_captured_records_to_the_cent(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $v = PmdVectors::JANUARY_2026_12PCT;
        $acq = PmdVectors::ACQUISITION;

        $property = Property::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'label' => 'La Raigne 12',
        ]);
        $purchase = Purchase::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'purchase_price_cents' => $acq['purchase_price_cents'],
            'deposit_cents' => $acq['deposit_cents'],
            'bond_funded_cents' => $acq['bond_funded_cents'],
        ]);
        $purchase->costs()->create([
            'ownership_entity_id' => $world['entity']->id,
            'kind' => 'transfer',
            'amount_cents' => $acq['transfer_cents'],
            'occurred_on' => '2025-03-01',
        ]);
        $purchase->costs()->create([
            'ownership_entity_id' => $world['entity']->id,
            'kind' => 'legal',
            'amount_cents' => $acq['legal_cents'],
            'occurred_on' => '2025-03-01',
        ]);
        $purchase->costs()->create([
            'ownership_entity_id' => $world['entity']->id,
            'kind' => 'registration',
            'amount_cents' => $acq['registration_cents'],
            'occurred_on' => '2025-03-01',
        ]);

        $bond = Bond::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'original_principal_cents' => $v['principal_cents'],
            'scheduled_repayment_cents' => $v['scheduled_repayment_cents'],
            'first_payment_on' => '2026-01-01',
        ]);
        BondRateChange::query()->create([
            'ownership_entity_id' => $world['entity']->id,
            'bond_id' => $bond->id,
            'effective_on' => '2025-01-01',
            'rate_bps' => $v['rate_bps'],
        ]);
        BondMovement::query()->create([
            'ownership_entity_id' => $world['entity']->id,
            'bond_id' => $bond->id,
            'type' => 'scheduled_repayment',
            'amount_cents' => $v['scheduled_repayment_cents'],
            'occurred_on' => '2026-01-31',
        ]);

        $tenant = Tenant::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $lease = Lease::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
            'contractual_rent_cents' => 950_000,
            'starts_on' => '2025-03-01',
        ]);
        RentalReceipt::query()->create([
            'ownership_entity_id' => $world['entity']->id,
            'lease_id' => $lease->id,
            'received_on' => '2026-01-01',
            'amount_cents' => 950_000,
            'status' => 'confirmed',
        ]);
        Expense::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'category' => 'levy',
            'amount_cents' => 185_000,
            'occurred_on' => '2026-01-07',
            'relates_to_on' => '2026-01-01',
        ]);
        Expense::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'category' => 'insurance',
            'amount_cents' => 125_000,
            'occurred_on' => '2026-01-05',
            'relates_to_on' => '2026-01-01',
        ]);

        $response = $this->getJson("/api/v1/properties/{$property->id}/cash-flow?month=2026-01-01")
            ->assertOk();

        $input = 'captured La Raigne: rent R9,500 received; opex R3,100; bond R1,200,000 at 12% January 2026';
        $this->assertSame('9500.00', $response->json('data.vacancy_adjusted_rental'));
        $this->assertSame('9500.00', $response->json('data.received_rental'));
        $this->assertSame('3100.00', $response->json('data.operating_expenses'));
        $this->assertSame('6400.00', $response->json('data.net_operating_income'));
        $this->assertSame('12230.14', $response->json('data.financing_cost'));
        $this->assertSame('13213.01', $response->json('data.total_bond_payment'));
        $this->assertSame('-5830.14', $response->json('data.profit_after_interest'));
        $this->assertSame('-6813.01', $response->json('data.net_cash_flow'));
        $this->assertSame('ZAR', $response->json('data.currency'));
        $this->assertSame('CALCULATED', $response->json('data.value_label'));
        $this->assertCents(-583_014, (int) round((float) $response->json('data.profit_after_interest') * 100), 'profit after interest', $input, 'PropertyCashFlowEngine v1 via HTTP');
        $this->assertCents(-681_301, (int) round((float) $response->json('data.net_cash_flow') * 100), 'net cash flow', $input, 'PropertyCashFlowEngine v1 via HTTP');

        $this->assertDatabaseHas('financial_periods', [
            'property_id' => $property->id,
            'kind' => 'current',
        ]);
        $this->assertDatabaseHas('arrears', [
            'lease_id' => $lease->id,
            'amount_cents' => 0,
        ]);
    }

    #[Test]
    public function january_cash_flow_uses_the_projected_instalment_when_no_movement_is_captured(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $v = PmdVectors::JANUARY_2026_12PCT;
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        Bond::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'original_principal_cents' => $v['principal_cents'],
            'scheduled_repayment_cents' => $v['scheduled_repayment_cents'],
            'first_payment_on' => '2026-01-01',
        ]);
        BondRateChange::query()->create([
            'ownership_entity_id' => $world['entity']->id,
            'bond_id' => Bond::query()->where('property_id', $property->id)->value('id'),
            'effective_on' => '2025-01-01',
            'rate_bps' => $v['rate_bps'],
        ]);
        $tenant = Tenant::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $lease = Lease::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
            'contractual_rent_cents' => 950_000,
            'starts_on' => '2025-03-01',
        ]);
        RentalReceipt::query()->create([
            'ownership_entity_id' => $world['entity']->id,
            'lease_id' => $lease->id,
            'received_on' => '2026-01-01',
            'amount_cents' => 950_000,
            'status' => 'confirmed',
        ]);
        Expense::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'category' => 'levy',
            'amount_cents' => 185_000,
            'occurred_on' => '2026-01-07',
            'relates_to_on' => '2026-01-01',
        ]);
        Expense::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'category' => 'insurance',
            'amount_cents' => 125_000,
            'occurred_on' => '2026-01-05',
            'relates_to_on' => '2026-01-01',
        ]);

        $this->getJson("/api/v1/properties/{$property->id}/cash-flow?month=2026-01-01")
            ->assertOk()
            ->assertJsonPath('data.financing_cost', '12230.14')
            ->assertJsonPath('data.total_bond_payment', '13213.01')
            ->assertJsonPath('data.net_cash_flow', '-6813.01');
        $this->assertDatabaseCount('bond_movements', 0);
    }

    #[Test]
    public function an_escalation_does_not_rewrite_earlier_months(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $tenant = Tenant::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $lease = Lease::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
            'contractual_rent_cents' => 950_000,
            'starts_on' => '2025-03-01',
        ]);
        RentalReceipt::query()->create([
            'ownership_entity_id' => $world['entity']->id,
            'lease_id' => $lease->id,
            'received_on' => '2026-01-01',
            'amount_cents' => 950_000,
            'status' => 'confirmed',
        ]);
        $this->postJson("/api/v1/leases/{$lease->id}/escalations", [
            'effective_on' => '2026-03-01',
            'new_rent_cents' => 1_045_000,
        ])->assertCreated();

        $this->getJson("/api/v1/properties/{$property->id}/cash-flow?month=2026-01-01")
            ->assertOk()
            ->assertJsonPath('data.gross_rental', '9500.00');
        $this->getJson("/api/v1/properties/{$property->id}/cash-flow?month=2026-03-01")
            ->assertOk()
            ->assertJsonPath('data.gross_rental', '10450.00');
        $this->assertDatabaseHas('leases', [
            'id' => $lease->id,
            'contractual_rent_cents' => 950_000,
        ]);
    }

    #[Test]
    public function contractual_and_received_rental_never_substitute(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $tenant = Tenant::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $lease = Lease::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
            'contractual_rent_cents' => 950_000,
            'starts_on' => '2025-03-01',
        ]);
        RentalReceipt::query()->create([
            'ownership_entity_id' => $world['entity']->id,
            'lease_id' => $lease->id,
            'received_on' => '2026-01-01',
            'amount_cents' => 500_000,
            'status' => 'confirmed',
        ]);

        $this->getJson("/api/v1/properties/{$property->id}/cash-flow?month=2026-01-01")
            ->assertOk()
            ->assertJsonPath('data.gross_rental', '9500.00')
            ->assertJsonPath('data.received_rental', '5000.00')
            ->assertJsonPath('data.vacancy_adjusted_rental', '9500.00');
    }

    #[Test]
    public function an_explicit_write_off_is_the_only_unrecoverable_reduction_of_vacancy_adjusted_rental(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $written = PmdVectors::JANUARY_WRITE_OFF;
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $tenant = Tenant::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $lease = Lease::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
            'contractual_rent_cents' => $written['contractual_cents'],
            'starts_on' => '2025-03-01',
        ]);
        RentalReceipt::query()->create([
            'ownership_entity_id' => $world['entity']->id,
            'lease_id' => $lease->id,
            'received_on' => '2026-01-01',
            'amount_cents' => $written['received_cents'],
            'status' => 'confirmed',
        ]);
        $this->postJson("/api/v1/leases/{$lease->id}/write-offs", [
            'period_on' => '2026-01-01',
            'amount_cents' => $written['written_off_cents'],
        ])->assertCreated();

        $this->getJson("/api/v1/properties/{$property->id}/cash-flow?month=2026-01-01")
            ->assertOk()
            ->assertJsonPath('data.gross_rental', '9500.00')
            ->assertJsonPath('data.received_rental', '5000.00')
            ->assertJsonPath('data.vacancy_adjusted_rental', '5000.00');
        $this->assertDatabaseHas('arrears', [
            'lease_id' => $lease->id,
            'written_off_cents' => $written['written_off_cents'],
            'amount_cents' => $written['arrears_cents'],
        ]);
    }

    #[Test]
    public function dated_vacancy_is_prorated_and_not_inferred_from_missing_receipts(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $v = PmdVectors::JANUARY_VACANCY_11_DAYS;
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $tenant = Tenant::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $lease = Lease::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
            'contractual_rent_cents' => $v['contractual_cents'],
            'starts_on' => '2025-03-01',
        ]);
        $this->postJson("/api/v1/leases/{$lease->id}/vacancies", [
            'starts_on' => '2026-01-10',
            'ends_on' => '2026-01-20',
        ])->assertCreated();
        RentalReceipt::query()->create([
            'ownership_entity_id' => $world['entity']->id,
            'lease_id' => $lease->id,
            'received_on' => '2026-01-25',
            'amount_cents' => $v['occupied_cents'],
            'status' => 'confirmed',
        ]);

        $this->getJson("/api/v1/properties/{$property->id}/cash-flow?month=2026-01-01")
            ->assertOk()
            ->assertJsonPath('data.gross_rental', '9500.00')
            ->assertJsonPath('data.vacancy_adjusted_rental', '6129.03')
            ->assertJsonPath('data.received_rental', '6129.03');
        $this->assertDatabaseHas('arrears', [
            'lease_id' => $lease->id,
            'amount_cents' => 0,
        ]);
    }

    #[Test]
    public function twelve_months_of_captured_expenses_match_the_pinned_year_cash_flow(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $v = PmdVectors::JANUARY_2026_12PCT;
        $property = $this->captureBondedRental($world['entity']->id, $v);

        foreach (PmdVectors::TWELVE_MONTH_2026 as $row) {
            $month = sprintf('2026-%02d-01', $row['month']);
            $end = (new \DateTimeImmutable($month))->modify('last day of this month')->format('Y-m-d');
            BondMovement::query()->create([
                'ownership_entity_id' => $world['entity']->id,
                'bond_id' => $property['bond_id'],
                'type' => 'scheduled_repayment',
                'amount_cents' => $v['scheduled_repayment_cents'],
                'occurred_on' => $end,
            ]);
            if ($row['month'] > 1) {
                RentalReceipt::query()->create([
                    'ownership_entity_id' => $world['entity']->id,
                    'lease_id' => $property['lease_id'],
                    'received_on' => $month,
                    'amount_cents' => 950_000,
                    'status' => 'confirmed',
                ]);
                Expense::factory()->create([
                    'ownership_entity_id' => $world['entity']->id,
                    'property_id' => $property['id'],
                    'category' => 'levy',
                    'amount_cents' => 185_000,
                    'occurred_on' => $month,
                    'relates_to_on' => $month,
                ]);
                Expense::factory()->create([
                    'ownership_entity_id' => $world['entity']->id,
                    'property_id' => $property['id'],
                    'category' => 'insurance',
                    'amount_cents' => 125_000,
                    'occurred_on' => $month,
                    'relates_to_on' => $month,
                ]);
            }

            $response = $this->getJson("/api/v1/properties/{$property['id']}/cash-flow?month={$month}")->assertOk();
            $this->assertSame('-6813.01', $response->json('data.net_cash_flow'));
            $this->assertSame(PmdVectors::TWELVE_MONTH_2026[$row['month'] - 1]['profit_cents'], (int) round((float) $response->json('data.profit_after_interest') * 100));
        }

        $year = $this->getJson("/api/v1/properties/{$property['id']}/year?year=2026")->assertOk();
        $this->assertSame('-66327.87', $year->json('data.figures.profit_after_interest_cents'));
        $this->assertSame('-81756.12', $year->json('data.figures.net_cash_flow_cents'));
        $this->assertSame('CALCULATED', $year->json('data.value_label'));
    }

    /**
     * @param  array<string, int>  $v
     * @return array{id: string, bond_id: string, lease_id: string}
     */
    private function captureBondedRental(string $entityId, array $v): array
    {
        $property = Property::factory()->create([
            'ownership_entity_id' => $entityId,
            'label' => 'La Raigne 12',
        ]);
        $bond = Bond::factory()->create([
            'ownership_entity_id' => $entityId,
            'property_id' => $property->id,
            'original_principal_cents' => $v['principal_cents'],
            'scheduled_repayment_cents' => $v['scheduled_repayment_cents'],
            'first_payment_on' => '2026-01-01',
        ]);
        BondRateChange::query()->create([
            'ownership_entity_id' => $entityId,
            'bond_id' => $bond->id,
            'effective_on' => '2025-01-01',
            'rate_bps' => $v['rate_bps'],
        ]);
        $tenant = Tenant::factory()->create(['ownership_entity_id' => $entityId]);
        $lease = Lease::factory()->create([
            'ownership_entity_id' => $entityId,
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
            'contractual_rent_cents' => 950_000,
            'starts_on' => '2025-03-01',
        ]);
        RentalReceipt::query()->create([
            'ownership_entity_id' => $entityId,
            'lease_id' => $lease->id,
            'received_on' => '2026-01-01',
            'amount_cents' => 950_000,
            'status' => 'confirmed',
        ]);
        Expense::factory()->create([
            'ownership_entity_id' => $entityId,
            'property_id' => $property->id,
            'category' => 'levy',
            'amount_cents' => 185_000,
            'occurred_on' => '2026-01-07',
            'relates_to_on' => '2026-01-01',
        ]);
        Expense::factory()->create([
            'ownership_entity_id' => $entityId,
            'property_id' => $property->id,
            'category' => 'insurance',
            'amount_cents' => 125_000,
            'occurred_on' => '2026-01-05',
            'relates_to_on' => '2026-01-01',
        ]);

        return ['id' => $property->id, 'bond_id' => $bond->id, 'lease_id' => $lease->id];
    }
}
