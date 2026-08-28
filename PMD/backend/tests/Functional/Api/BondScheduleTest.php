<?php

namespace Tests\Functional\Api;

use App\Models\Bond;
use App\Models\BondMovement;
use App\Models\BondRateChange;
use App\Models\Property;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\FunctionalTestCase;

class BondScheduleTest extends FunctionalTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function the_schedule_endpoint_returns_the_january_2026_vector(): void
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

        $this->getJson("/api/v1/bonds/{$bond->id}/schedule?through=2026-01-31")
            ->assertOk()
            ->assertJsonPath('engine_version', '1')
            ->assertJsonPath('data.0.interest', '12230.14')
            ->assertJsonPath('data.0.capital', '982.87')
            ->assertJsonPath('data.0.closing', '1199017.13')
            ->assertJsonPath('data.0.value_label', 'ACTUAL')
            ->assertJsonPath('data.0.currency', 'ZAR')
            ->assertJsonPath('remaining_months', PmdVectors::REMAINING_MONTHS_AFTER_JANUARY_2026);
    }

    #[Test]
    public function the_schedule_projects_the_instalment_when_no_movement_is_captured(): void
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

        $this->getJson("/api/v1/bonds/{$bond->id}/schedule?through=2026-01-31")
            ->assertOk()
            ->assertJsonPath('data.0.interest', '12230.14')
            ->assertJsonPath('data.0.capital', '982.87')
            ->assertJsonPath('data.0.closing', '1199017.13')
            ->assertJsonPath('data.0.value_label', 'PROJECTED')
            ->assertJsonPath('remaining_months', PmdVectors::REMAINING_MONTHS_AFTER_JANUARY_2026);

        $this->assertDatabaseCount('bond_movements', 0);
    }

    #[Test]
    public function a_disagreeing_statement_raises_a_reconciliation_item(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $v = PmdVectors::JANUARY_2026_12PCT;
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $bond = Bond::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'original_principal_cents' => $v['principal_cents'],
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

        $this->postJson("/api/v1/bonds/{$bond->id}/statements", [
            'statement_on' => '2026-01-31',
            'closing_balance_cents' => $v['closing_cents'] + 1,
        ])
            ->assertCreated()
            ->assertJsonPath('reconciled', false)
            ->assertJsonPath('schedule_closing', '1199017.13');

        $this->assertDatabaseHas('bond_reconciliation_items', [
            'bond_id' => $bond->id,
            'difference_cents' => 1,
        ]);

        $this->getJson("/api/v1/bonds/{$bond->id}")
            ->assertOk()
            ->assertJsonPath('data.bank', $bond->bank)
            ->assertJsonPath('data.reconciliation_items.0.difference', '0.01')
            ->assertJsonPath('data.reconciliation_items.0.currency', 'ZAR');
    }
}
