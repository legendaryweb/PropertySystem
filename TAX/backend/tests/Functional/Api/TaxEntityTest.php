<?php

namespace Tests\Functional\Api;

use App\Models\TaxEntity;
use App\Models\TaxProfile;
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
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $entity = TaxEntity::factory()->create(['name' => 'Before', 'created_by' => $user->id]);

        $this->patchJson("/api/v1/tax-entities/{$entity->id}", ['name' => 'After'])
            ->assertOk()
            ->assertJsonPath('data.name', 'After');
    }

    #[Test]
    public function an_entity_can_be_deleted(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $entity = TaxEntity::factory()->create(['created_by' => $user->id]);

        $this->deleteJson("/api/v1/tax-entities/{$entity->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Deleted');

        $this->assertDatabaseMissing('tax_entities', ['id' => $entity->id]);
    }

    #[Test]
    public function a_grant_holder_who_is_not_the_creator_cannot_update_or_delete_the_entity(): void
    {
        $creator = User::factory()->create();
        $viewer = User::factory()->create();

        $entity = TaxEntity::factory()->create(['name' => 'Creator Co', 'created_by' => $creator->id]);
        $profile = TaxProfile::factory()->create(['tax_entity_id' => $entity->id]);
        $profile->grants()->create(['user_id' => $creator->id, 'grant_level' => 'owner']);
        $profile->grants()->create(['user_id' => $viewer->id, 'grant_level' => 'admin']);

        Sanctum::actingAs($viewer);

        $this->getJson("/api/v1/tax-entities/{$entity->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Creator Co');

        $this->patchJson("/api/v1/tax-entities/{$entity->id}", ['name' => 'Hijacked'])
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden');

        $this->deleteJson("/api/v1/tax-entities/{$entity->id}")
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden');

        $this->assertDatabaseHas('tax_entities', ['id' => $entity->id, 'name' => 'Creator Co']);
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
