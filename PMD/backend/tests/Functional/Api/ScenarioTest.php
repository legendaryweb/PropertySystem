<?php

namespace Tests\Functional\Api;

use App\Models\Bond;
use App\Models\BondMovement;
use App\Models\BondRateChange;
use App\Models\Expense;
use App\Models\Lease;
use App\Models\Property;
use App\Models\Tenant;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\FunctionalTestCase;

class ScenarioTest extends FunctionalTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function a_scenario_run_leaves_every_actual_row_untouched(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $tenant = Tenant::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        Lease::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
            'contractual_rent_cents' => 950_000,
            'starts_on' => '2025-03-01',
        ]);
        $expense = Expense::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'amount_cents' => 310_000,
            'relates_to_on' => '2026-01-01',
            'occurred_on' => '2026-01-07',
        ]);

        $create = $this->postJson('/api/v1/scenarios', [
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'name' => 'Levy up R200',
            'modifications' => [
                ['family' => 'expense', 'field' => 'operating_expenses', 'delta_cents' => 20_000],
            ],
        ])->assertCreated();

        $id = $create->json('data.id');
        $this->getJson("/api/v1/scenarios/{$id}/compute?month=2026-01-01")
            ->assertOk()
            ->assertJsonPath('data.modified.value_label', 'PROJECTED')
            ->assertJsonPath('data.base.gross_rental', '9500.00')
            ->assertJsonPath('data.base.operating_expenses', '3100.00')
            ->assertJsonPath('data.modified.operating_expenses', '3300.00');

        $this->assertDatabaseHas('expenses', [
            'id' => $expense->id,
            'amount_cents' => 310_000,
        ]);
        $this->assertSame(1, Expense::query()->count());
        $this->assertDatabaseCount('leases', 1);
        $this->assertDatabaseCount('bonds', 0);
        $this->assertDatabaseCount('financial_periods', 0);
        $this->assertDatabaseCount('scenario_results', 1);
    }

    #[Test]
    public function an_interest_rate_scenario_recomputes_amortisation_and_does_not_persist_the_rate(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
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

        $create = $this->postJson('/api/v1/scenarios', [
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'name' => 'Rates +50 bps',
            'modifications' => [
                ['family' => 'interest', 'field' => 'rate_bps', 'delta_cents' => 50],
            ],
        ])->assertCreated();

        $this->getJson('/api/v1/scenarios/'.$create->json('data.id').'/compute?month=2026-01-01')
            ->assertOk()
            ->assertJsonPath('data.base.financing_cost', '12230.14')
            ->assertJsonPath('data.base.value_label', 'ACTUAL')
            ->assertJsonPath('data.modified.financing_cost', '12739.73')
            ->assertJsonPath('data.modified.value_label', 'PROJECTED')
            ->assertJsonPath('data.required_capital', '0.00');

        $this->assertDatabaseCount('bond_rate_changes', 1);
        $this->assertDatabaseHas('bond_rate_changes', [
            'bond_id' => $bond->id,
            'rate_bps' => 1_200,
        ]);
        $this->assertDatabaseCount('financial_periods', 0);
    }

    #[Test]
    public function two_scenarios_compare_side_by_side_only_on_the_same_property_and_month(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $other = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        Expense::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'amount_cents' => 310_000,
            'relates_to_on' => '2026-01-01',
            'occurred_on' => '2026-01-07',
        ]);

        $levy = $this->postJson('/api/v1/scenarios', [
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'name' => 'Levy up',
            'modifications' => [
                ['family' => 'expense', 'field' => 'operating_expenses', 'delta_cents' => 20_000],
            ],
        ])->assertCreated();
        $rates = $this->postJson('/api/v1/scenarios', [
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'name' => 'Rates +50 bps',
            'modifications' => [
                ['family' => 'interest', 'field' => 'rate_bps', 'delta_cents' => 50],
            ],
        ])->assertCreated();
        $mismatch = $this->postJson('/api/v1/scenarios', [
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $other->id,
            'name' => 'Other unit',
            'modifications' => [
                ['family' => 'rental', 'field' => 'contractual_rental', 'delta_cents' => 10_000],
            ],
        ])->assertCreated();

        $this->getJson('/api/v1/scenarios?ownership_entity_id='.$world['entity']->id)
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->getJson('/api/v1/scenarios/'.$levy->json('data.id').'/compare/'.$mismatch->json('data.id').'?month=2026-01-01')
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed');

        $this->getJson('/api/v1/scenarios/'.$levy->json('data.id').'/compare/'.$rates->json('data.id').'?month=2026-01-01')
            ->assertOk()
            ->assertJsonPath('data.comparable', true)
            ->assertJsonPath('data.left.modified.operating_expenses', '3300.00')
            ->assertJsonPath('data.right.modified.operating_expenses', '3100.00')
            ->assertJsonPath('data.base.value_label', 'ACTUAL')
            ->assertJsonPath('data.left.modified.value_label', 'PROJECTED');

        $this->assertDatabaseCount('expenses', 1);
        $this->assertDatabaseCount('financial_periods', 0);
    }
}
