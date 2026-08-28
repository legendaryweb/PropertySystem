<?php

namespace Tests\Integration;

use App\Domain\Assumptions\AssumptionKey;
use App\Models\Assumption;
use App\Models\AssumptionSet;
use App\Models\Bond;
use App\Models\BondMovement;
use App\Models\BondRateChange;
use App\Models\Calculation;
use App\Models\Expense;
use App\Models\Lease;
use App\Models\Property;
use App\Models\RentalReceipt;
use App\Models\Tenant;
use App\Services\PropertyPerformanceService;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\IntegrationTestCase;

final class CalculationReproducibilityTest extends IntegrationTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function a_stored_january_calculation_is_unchanged_after_a_later_assumption_version(): void
    {
        $world = $this->ownerWithEntity();
        $v = PmdVectors::JANUARY_2026_12PCT;
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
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

        $flow = app(PropertyPerformanceService::class)->forMonth($property, new DateTimeImmutable('2026-01-01'), persist: true);
        $stored = Calculation::query()->where('property_id', $property->id)->firstOrFail();

        $set = AssumptionSet::query()->create([
            'ownership_entity_id' => $world['entity']->id,
            'name' => 'Default',
        ]);
        Assumption::query()->create([
            'ownership_entity_id' => $world['entity']->id,
            'assumption_set_id' => $set->id,
            'key' => AssumptionKey::BondProjectionRate,
            'value' => 1_400,
            'effective_from' => '2026-02-01',
        ]);

        $again = app(PropertyPerformanceService::class)->forMonth($property, new DateTimeImmutable('2026-01-01'), persist: true);

        $this->assertSame($flow->profitAfterInterestCents, $again->profitAfterInterestCents);
        $this->assertSame(-583_014, $stored->fresh()->result['profit_after_interest_cents']);
        $this->assertSame(-681_301, $stored->fresh()->result['net_cash_flow_cents']);
        $this->assertSame('PropertyCashFlowEngine', $stored->engine);
        $this->assertSame('1', $stored->engine_version);
    }
}
