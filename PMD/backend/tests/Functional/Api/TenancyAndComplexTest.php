<?php

namespace Tests\Functional\Api;

use App\Models\Property;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\FunctionalTestCase;

final class TenancyAndComplexTest extends FunctionalTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function a_lease_with_a_deposit_records_the_deposit_as_a_liability_not_income(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);

        $created = $this->postJson('/api/v1/leases', [
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'tenant_name' => 'Aisha Nkosi',
            'contractual_rent_cents' => 950_000,
            'starts_on' => '2025-03-01',
            'deposit_cents' => 1_900_000,
        ])->assertCreated();

        $this->assertSame('19000.00', $created->json('data.deposit'));
        $this->assertDatabaseHas('tenant_deposits', [
            'lease_id' => $created->json('data.id'),
            'amount_cents' => 1_900_000,
        ]);

        $this->postJson('/api/v1/leases/'.$created->json('data.id').'/receipts', [
            'received_on' => '2026-01-01',
            'amount_cents' => 950_000,
        ])->assertCreated();

        $this->postJson('/api/v1/leases/'.$created->json('data.id').'/invoices', [
            'period_on' => '2026-01-01',
            'amount_cents' => 950_000,
        ])->assertCreated();

        $this->assertDatabaseCount('rental_receipts', 1);
        $this->assertDatabaseCount('rental_invoices', 1);
        $this->assertDatabaseMissing('expenses', ['note' => 'deposit']);
        $this->assertDatabaseHas('arrears', [
            'lease_id' => $created->json('data.id'),
            'received_cents' => 950_000,
            'amount_cents' => 0,
        ]);
    }

    #[Test]
    public function complexes_body_corporates_and_agms_round_trip(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);

        $complex = $this->postJson('/api/v1/complexes', [
            'ownership_entity_id' => $world['entity']->id,
            'name' => 'Die Hoewes Park Estate',
            'suburb' => 'Die Hoewes',
        ])->assertCreated();

        $this->postJson('/api/v1/complexes/'.$complex->json('data.id').'/body-corporates', [
            'name' => 'Hoewes BC',
            'managing_agent' => 'Pretor',
        ])->assertCreated();

        $this->postJson('/api/v1/complexes/'.$complex->json('data.id').'/agms', [
            'held_on' => '2026-02-12',
            'resolution' => 'Special levy of R4,200 approved.',
        ])->assertCreated();

        $this->getJson('/api/v1/complexes?ownership_entity_id='.$world['entity']->id)
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Die Hoewes Park Estate')
            ->assertJsonPath('data.0.body_corporates.0.name', 'Hoewes BC')
            ->assertJsonPath('data.0.agm_records.0.held_on', '2026-02-12');
    }

    #[Test]
    public function expenses_bonds_and_leases_require_an_ownership_entity_filter(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);

        $this->getJson('/api/v1/expenses')->assertStatus(422)->assertJsonPath('code', 'validation_failed');
        $this->getJson('/api/v1/bonds')->assertStatus(422)->assertJsonPath('code', 'validation_failed');
        $this->getJson('/api/v1/leases')->assertStatus(422)->assertJsonPath('code', 'validation_failed');
    }
}
