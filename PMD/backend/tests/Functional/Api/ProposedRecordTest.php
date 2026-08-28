<?php

namespace Tests\Functional\Api;

use App\Models\Bond;
use App\Models\BondMovement;
use App\Models\BondRateChange;
use App\Models\Expense;
use App\Models\Lease;
use App\Models\Property;
use App\Models\RentalReceipt;
use App\Models\Tenant;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\FunctionalTestCase;

final class ProposedRecordTest extends FunctionalTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function confirming_an_expense_proposal_creates_the_confirmed_expense(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);

        $created = $this->postJson('/api/v1/proposed-records', [
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'entity' => 'expense',
            'payload' => [
                'category' => 'levy',
                'amount_cents' => 185_000,
                'occurred_on' => '2026-01-07',
                'relates_to_on' => '2026-01-01',
            ],
        ])->assertCreated();

        $this->postJson('/api/v1/proposed-records/'.$created->json('data.id').'/confirm')
            ->assertOk();

        $this->assertDatabaseHas('expenses', [
            'property_id' => $property->id,
            'category' => 'levy',
            'amount_cents' => 185_000,
            'status' => 'confirmed',
        ]);
        $this->assertSame(1, Expense::query()->count());
    }

    #[Test]
    public function confirming_a_rental_receipt_proposal_creates_the_receipt(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $tenant = Tenant::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $lease = Lease::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
        ]);

        $created = $this->postJson('/api/v1/proposed-records', [
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'entity' => 'rental_receipt',
            'payload' => [
                'lease_id' => $lease->id,
                'amount_cents' => 950_000,
                'received_on' => '2026-01-01',
            ],
        ])->assertCreated();

        $this->postJson('/api/v1/proposed-records/'.$created->json('data.id').'/confirm')
            ->assertOk();

        $this->assertDatabaseHas('rental_receipts', [
            'lease_id' => $lease->id,
            'amount_cents' => 950_000,
            'status' => 'confirmed',
        ]);
        $this->assertSame(1, RentalReceipt::query()->count());
    }

    #[Test]
    public function confirming_a_bond_movement_proposal_creates_the_movement(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $bond = Bond::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
        ]);
        BondRateChange::query()->create([
            'ownership_entity_id' => $world['entity']->id,
            'bond_id' => $bond->id,
            'effective_on' => '2025-01-01',
            'rate_bps' => 1200,
        ]);

        $created = $this->postJson('/api/v1/proposed-records', [
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'entity' => 'bond_movement',
            'payload' => [
                'bond_id' => $bond->id,
                'type' => 'additional_repayment',
                'amount_cents' => 5_000_000,
                'occurred_on' => '2026-01-10',
            ],
        ])->assertCreated();

        $this->postJson('/api/v1/proposed-records/'.$created->json('data.id').'/confirm')
            ->assertOk();

        $this->assertDatabaseHas('bond_movements', [
            'bond_id' => $bond->id,
            'type' => 'additional_repayment',
            'amount_cents' => 5_000_000,
        ]);
        $this->assertSame(1, BondMovement::query()->count());
    }

    #[Test]
    public function a_missing_payload_field_does_not_confirm(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);

        $created = $this->postJson('/api/v1/proposed-records', [
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'entity' => 'expense',
            'payload' => ['category' => 'levy'],
        ])->assertCreated();

        $this->postJson('/api/v1/proposed-records/'.$created->json('data.id').'/confirm')
            ->assertStatus(422);

        $this->assertDatabaseCount('expenses', 0);
        $this->assertDatabaseHas('proposed_records', [
            'id' => $created->json('data.id'),
            'status' => 'proposed',
        ]);
    }

    #[Test]
    public function rejecting_a_proposal_does_not_create_an_actual(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);

        $created = $this->postJson('/api/v1/proposed-records', [
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'entity' => 'expense',
            'payload' => [
                'category' => 'levy',
                'amount_cents' => 185_000,
                'occurred_on' => '2026-01-07',
            ],
        ])->assertCreated();

        $this->postJson('/api/v1/proposed-records/'.$created->json('data.id').'/reject')
            ->assertOk();

        $this->assertDatabaseCount('expenses', 0);
        $this->assertDatabaseHas('proposed_records', [
            'id' => $created->json('data.id'),
            'status' => 'rejected',
        ]);
        $this->postJson('/api/v1/proposed-records/'.$created->json('data.id').'/confirm')
            ->assertStatus(409);
    }
}
