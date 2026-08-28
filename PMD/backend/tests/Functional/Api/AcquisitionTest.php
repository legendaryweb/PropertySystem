<?php

namespace Tests\Functional\Api;

use App\Models\Property;
use App\Models\Purchase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\FunctionalTestCase;

final class AcquisitionTest extends FunctionalTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function acquisition_costs_and_owned_valuations_round_trip_with_decimal_money(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $purchase = Purchase::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
        ]);

        $this->postJson("/api/v1/purchases/{$purchase->id}/costs", [
            'kind' => 'transfer',
            'amount_cents' => 32_500_00,
            'occurred_on' => '2025-03-01',
        ])
            ->assertCreated()
            ->assertJsonPath('data.amount', '32500.00')
            ->assertJsonPath('data.currency', 'ZAR')
            ->assertJsonPath('data.kind', 'transfer');

        $this->postJson("/api/v1/properties/{$property->id}/valuations", [
            'amount_cents' => 1_150_000_00,
            'basis' => 'bank',
            'valued_on' => '2026-01-15',
        ])
            ->assertCreated()
            ->assertJsonPath('data.amount', '1150000.00')
            ->assertJsonPath('data.basis', 'bank')
            ->assertJsonPath('data.currency', 'ZAR');

        $this->assertDatabaseHas('outbox_events', [
            'entity' => 'valuation',
        ]);
        $this->getJson('/api/v1/changes?since=0')
            ->assertOk()
            ->assertJsonPath('data.0.entity', 'valuation');

        $this->getJson("/api/v1/properties/{$property->id}")
            ->assertOk()
            ->assertJsonPath('data.purchase_id', $purchase->id)
            ->assertJsonPath('data.acquisition_costs.0.kind', 'transfer')
            ->assertJsonPath('data.acquisition_costs.0.amount', '32500.00')
            ->assertJsonMissingPath('data.asking_price')
            ->assertJsonMissingPath('data.listing_price');
    }
}
