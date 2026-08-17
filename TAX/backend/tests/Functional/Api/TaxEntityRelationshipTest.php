<?php

namespace Tests\Functional\Api;

use App\Models\TaxEntity;
use App\Models\TaxProfile;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

/**
 * Phase 6.1 — relationships between tax entities (K §2.3).
 */
class TaxEntityRelationshipTest extends FunctionalTestCase
{
    #[Test]
    public function an_owner_can_link_owned_entities(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $holding = TaxEntity::factory()->create(['type' => 'business', 'created_by' => $user->id]);
        $subsidiary = TaxEntity::factory()->create(['type' => 'business', 'created_by' => $user->id]);

        $this->postJson("/api/v1/tax-entities/{$holding->id}/relationships", [
            'target_entity_id' => $subsidiary->id,
            'type' => 'shareholding',
            'share_count' => 1000,
            'share_class' => 'ordinary',
        ])->assertCreated()
            ->assertJsonPath('data.type', 'shareholding')
            ->assertJsonPath('data.share_count', 1000)
            ->assertJsonPath('data.target.id', $subsidiary->id);
    }

    #[Test]
    public function relationships_are_listed_for_a_visible_entity(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $holding = TaxEntity::factory()->create(['type' => 'business', 'created_by' => $user->id]);
        $subsidiary = TaxEntity::factory()->create(['type' => 'business', 'created_by' => $user->id]);

        self::relationship($holding, $subsidiary, 'shareholding');

        $this->getJson("/api/v1/tax-entities/{$holding->id}/relationships")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'shareholding')
            ->assertJsonPath('data.0.target.id', $subsidiary->id);
    }

    #[Test]
    public function relinking_the_same_pair_updates_in_place(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $holding = TaxEntity::factory()->create(['created_by' => $user->id]);
        $subsidiary = TaxEntity::factory()->create(['created_by' => $user->id]);

        $this->postJson("/api/v1/tax-entities/{$holding->id}/relationships", [
            'target_entity_id' => $subsidiary->id,
            'type' => 'shareholding',
            'share_count' => 1000,
        ])->assertCreated();

        // (source, target, type) is unique; relinking updates the payload.
        $this->postJson("/api/v1/tax-entities/{$holding->id}/relationships", [
            'target_entity_id' => $subsidiary->id,
            'type' => 'shareholding',
            'share_count' => 1200,
        ])->assertOk()
            ->assertJsonPath('data.share_count', 1200);

        $this->assertDatabaseHas('tax_entity_relationships', [
            'source_entity_id' => $holding->id,
            'target_entity_id' => $subsidiary->id,
            'type' => 'shareholding',
            'share_count' => 1200,
        ]);
    }

    #[Test]
    public function an_owner_can_delete_a_relationship(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $holding = TaxEntity::factory()->create(['created_by' => $user->id]);
        $subsidiary = TaxEntity::factory()->create(['created_by' => $user->id]);
        $relationship = self::relationship($holding, $subsidiary, 'beneficiary');

        $this->deleteJson("/api/v1/tax-entities/{$holding->id}/relationships/{$relationship->id}")
            ->assertOk();

        $this->assertDatabaseMissing('tax_entity_relationships', ['id' => $relationship->id]);
    }

    private static function relationship(TaxEntity $source, TaxEntity $target, string $type): \App\Models\TaxEntityRelationship
    {
        return $source->sourceRelationships()->create([
            'target_entity_id' => $target->id,
            'type' => $type,
        ]);
    }
}
