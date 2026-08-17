<?php

namespace Tests\Functional\Api;

use App\Models\TaxEntity;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

/**
 * Phase 6.0 — the trivial TAX resource round-trips through the standard
 * envelopes (D §6, D §5.2): create → show → list → update → destroy.
 */
class TaxEntityTest extends FunctionalTestCase
{
    #[Test]
    public function an_entity_can_be_created_and_read_back(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $created = $this->postJson('/api/v1/tax-entities', [
            'type' => 'trust',
            'name' => 'Buckley Heritage Trust',
            'tax_reference_number' => '9999999999',
        ])->assertCreated();

        $id = $created->json('data.id');

        $this->assertNotEmpty($id);
        $created->assertJsonPath('data.type', 'trust')
            ->assertJsonPath('data.name', 'Buckley Heritage Trust')
            ->assertJsonPath('data.tax_reference_number', '9999999999');

        $this->getJson("/api/v1/tax-entities/{$id}")
            ->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.name', 'Buckley Heritage Trust');
    }

    #[Test]
    public function an_entity_can_be_updated(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $entity = TaxEntity::factory()->create(['name' => 'Before']);

        $this->patchJson("/api/v1/tax-entities/{$entity->id}", ['name' => 'After'])
            ->assertOk()
            ->assertJsonPath('data.name', 'After');
    }

    #[Test]
    public function an_entity_can_be_deleted(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $entity = TaxEntity::factory()->create();

        $this->deleteJson("/api/v1/tax-entities/{$entity->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Deleted');

        $this->assertDatabaseMissing('tax_entities', ['id' => $entity->id]);
    }

    #[Test]
    public function type_is_validated_against_the_domain_enum(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/tax-entities', [
            'type' => 'nonsense',
            'name' => 'Bad Type',
        ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonPath('errors.type.0', 'The selected type is invalid.');
    }
}
