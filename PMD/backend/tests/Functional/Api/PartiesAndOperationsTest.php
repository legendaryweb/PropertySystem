<?php

namespace Tests\Functional\Api;

use App\Models\Property;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\FunctionalTestCase;

final class PartiesAndOperationsTest extends FunctionalTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function persons_and_organisations_round_trip_on_the_entity(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);

        $this->postJson('/api/v1/persons', [
            'ownership_entity_id' => $world['entity']->id,
            'name' => 'Aisha Nkosi',
            'role' => 'tenant',
        ])->assertCreated();

        $this->postJson('/api/v1/organisations', [
            'ownership_entity_id' => $world['entity']->id,
            'name' => 'Pretor Group',
            'kind' => 'managing_agent',
        ])->assertCreated();

        $this->getJson('/api/v1/parties?ownership_entity_id='.$world['entity']->id)
            ->assertOk()
            ->assertJsonPath('data.persons.0.name', 'Aisha Nkosi')
            ->assertJsonPath('data.persons.0.role', 'tenant')
            ->assertJsonPath('data.organisations.0.name', 'Pretor Group')
            ->assertJsonPath('data.organisations.0.kind', 'managing_agent');
    }

    #[Test]
    public function a_maintenance_event_is_recorded_against_the_property(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);

        $this->postJson('/api/v1/maintenance-events', [
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'kind' => 'plumbing',
            'occurred_on' => '2026-01-18',
            'amount_cents' => 45_000,
            'note' => 'Geyser valve',
        ])
            ->assertCreated()
            ->assertJsonPath('data.amount', '450.00')
            ->assertJsonPath('data.currency', 'ZAR')
            ->assertJsonPath('data.kind', 'plumbing');

        $this->getJson('/api/v1/maintenance-events?ownership_entity_id='.$world['entity']->id)
            ->assertOk()
            ->assertJsonPath('data.0.kind', 'plumbing')
            ->assertJsonPath('data.0.amount', '450.00')
            ->assertJsonPath('data.0.occurred_on', '2026-01-18')
            ->assertJsonPath('data.0.note', 'Geyser valve');
    }

    #[Test]
    public function other_property_income_lists_and_publishes_without_a_tax_code(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);

        $this->postJson('/api/v1/other-incomes', [
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'kind' => 'parking',
            'amount_cents' => 85_000,
            'occurred_on' => '2026-01-05',
            'relates_to_on' => '2026-01-01',
        ])
            ->assertCreated()
            ->assertJsonPath('data.amount', '850.00')
            ->assertJsonPath('data.kind', 'parking')
            ->assertJsonMissingPath('data.code');

        $this->getJson('/api/v1/other-incomes?ownership_entity_id='.$world['entity']->id)
            ->assertOk()
            ->assertJsonPath('data.0.kind', 'parking')
            ->assertJsonPath('data.0.amount', '850.00')
            ->assertJsonPath('data.0.occurred_on', '2026-01-05');

        $this->getJson('/api/v1/changes?since=0')
            ->assertOk()
            ->assertJsonPath('data.0.entity', 'other_income');

        $this->getJson("/api/v1/properties/{$property->id}/cash-flow?month=2026-01-01")
            ->assertOk()
            ->assertJsonPath('data.other_income', '850.00')
            ->assertJsonPath('data.gross_rental', '850.00');
    }
}
