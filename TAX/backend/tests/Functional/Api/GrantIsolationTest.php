<?php

namespace Tests\Functional\Api;

use App\Models\TaxEntity;
use App\Models\TaxProfile;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

/**
 * Phase 6.1 acceptance — the four structural isolation assertions in K §3.3.
 * Isolation is proven over real HTTP, not by a WHERE clause a refactor could
 * drop.
 */
class GrantIsolationTest extends FunctionalTestCase
{
    #[Test]
    public function a_user_cannot_read_or_write_an_ungranted_profile(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $profile = $this->profileFor($owner);

        Sanctum::actingAs($other);

        // Direct access 404s (invisible), not 403 — K §3.1, D §6.
        $this->assertInvisible('GET', "/api/v1/tax-profiles/{$profile->id}");
        $this->assertInvisible('PATCH', "/api/v1/tax-profiles/{$profile->id}", ['is_open' => false]);
        $this->assertInvisible('DELETE', "/api/v1/tax-profiles/{$profile->id}");

        // And it never appears in the other user's list.
        $this->getJson('/api/v1/tax-profiles')->assertOk()->assertJsonCount(0, 'data');
    }

    #[Test]
    public function a_revoked_grant_takes_effect_immediately(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $profile = $this->profileFor($owner, $viewer, 'view');

        Sanctum::actingAs($viewer);
        $this->getJson("/api/v1/tax-profiles/{$profile->id}")->assertOk();

        // Revoke the grant.
        Sanctum::actingAs($owner);
        $this->deleteJson("/api/v1/tax-profiles/{$profile->id}/grants/{$viewer->id}")->assertOk();

        // Immediately invisible — no cached grant survives the revocation.
        Sanctum::actingAs($viewer);
        $this->getJson("/api/v1/tax-profiles/{$profile->id}")->assertNotFound();
    }

    #[Test]
    public function a_cross_entity_reference_fails_closed_without_an_integrate_grant(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $trust = TaxEntity::factory()->create(['type' => 'trust', 'created_by' => $owner->id]);
        $trustProfile = TaxProfile::factory()->create(['tax_entity_id' => $trust->id]);
        $trustProfile->grants()->create(['user_id' => $owner->id, 'grant_level' => 'owner']);
        // view grants read, but NOT the ability to link the profile elsewhere.
        $trustProfile->grants()->create(['user_id' => $other->id, 'grant_level' => 'view']);

        $otherEntity = TaxEntity::factory()->create(['created_by' => $other->id]);

        Sanctum::actingAs($other);

        // Fails closed (403 entity_scope_violation) rather than silently
        // creating a relationship that omits the ungranted side.
        $this->postJson("/api/v1/tax-entities/{$otherEntity->id}/relationships", [
            'target_entity_id' => $trust->id,
            'type' => 'shareholding',
        ])
            ->assertForbidden()
            ->assertJsonPath('code', 'entity_scope_violation');
    }

    #[Test]
    public function an_integrate_grant_allows_the_cross_entity_reference(): void
    {
        $owner = User::factory()->create();
        $accountant = User::factory()->create();

        $trust = TaxEntity::factory()->create(['type' => 'trust', 'created_by' => $owner->id]);
        $trustProfile = TaxProfile::factory()->create(['tax_entity_id' => $trust->id]);
        $trustProfile->grants()->create(['user_id' => $owner->id, 'grant_level' => 'owner']);
        $trustProfile->grants()->create(['user_id' => $accountant->id, 'grant_level' => 'integrate']);

        $accountantEntity = TaxEntity::factory()->create(['created_by' => $accountant->id]);

        Sanctum::actingAs($accountant);

        $this->postJson("/api/v1/tax-entities/{$accountantEntity->id}/relationships", [
            'target_entity_id' => $trust->id,
            'type' => 'shareholding',
            'share_count' => 998,
            'share_class' => 'ordinary',
        ])->assertCreated()
            ->assertJsonPath('data.type', 'shareholding')
            ->assertJsonPath('data.share_count', 998);
    }

    #[Test]
    public function no_ungranted_profile_appears_on_any_pagination_page(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->profileFor($owner);
        }
        $granted = $this->profileFor($owner, $viewer, 'view');

        Sanctum::actingAs($viewer);

        $seen = [];
        $page = 1;
        do {
            $response = $this->getJson("/api/v1/tax-profiles?paginate=1&per_page=2&page={$page}")->assertOk();
            foreach ($response->json('data') as $row) {
                $seen[] = $row['id'];
            }
            $lastPage = $response->json('meta.last_page');
            $page++;
        } while ($page <= $lastPage);

        $this->assertSame([$granted->id], $seen);
    }

    #[Test]
    public function a_foreign_real_entity_uuid_is_invisible_not_forbidden(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $entity = TaxEntity::factory()->create(['created_by' => $owner->id]);
        $this->profileFor($owner);

        Sanctum::actingAs($stranger);

        $this->assertInvisible('GET', "/api/v1/tax-entities/{$entity->id}");
        $this->assertInvisible('PATCH', "/api/v1/tax-entities/{$entity->id}", ['name' => 'Hijacked']);
        $this->assertInvisible('DELETE', "/api/v1/tax-entities/{$entity->id}");

        $this->getJson('/api/v1/tax-entities')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->assertDatabaseHas('tax_entities', ['id' => $entity->id, 'name' => $entity->name]);
    }

    #[Test]
    public function a_foreign_real_profile_uuid_returns_the_same_envelope_as_a_missing_uuid(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $profile = $this->profileFor($owner);
        $missing = '00000000-0000-4000-8000-000000000000';

        Sanctum::actingAs($stranger);

        foreach ([$profile->id, $missing] as $id) {
            $this->assertInvisible('GET', "/api/v1/tax-profiles/{$id}");
            $this->assertInvisible('PATCH', "/api/v1/tax-profiles/{$id}", ['is_open' => false]);
            $this->assertInvisible('DELETE', "/api/v1/tax-profiles/{$id}");
            $this->assertInvisible('GET', "/api/v1/tax-profiles/{$id}/grants");
            $this->assertInvisible('POST', "/api/v1/tax-profiles/{$id}/grants", [
                'user_id' => $stranger->id,
                'grant_level' => 'view',
            ]);
        }
    }

    #[Test]
    public function linking_an_ungranted_foreign_entity_is_invisible_not_a_scope_violation(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        $foreign = TaxEntity::factory()->create(['type' => 'trust', 'created_by' => $owner->id]);
        $this->profileFor($owner);

        $own = TaxEntity::factory()->create(['created_by' => $stranger->id]);

        Sanctum::actingAs($stranger);

        $this->assertInvisible('GET', "/api/v1/tax-entities/{$foreign->id}/relationships");
        $this->assertInvisible('POST', "/api/v1/tax-entities/{$own->id}/relationships", [
            'target_entity_id' => $foreign->id,
            'type' => 'shareholding',
        ]);
        $this->assertDatabaseMissing('tax_entity_relationships', [
            'source_entity_id' => $own->id,
            'target_entity_id' => $foreign->id,
        ]);
    }

    private function profileFor(User $owner, ?User $grantee = null, string $level = 'view'): TaxProfile
    {
        $entity = TaxEntity::factory()->create(['created_by' => $owner->id]);
        $profile = TaxProfile::factory()->create(['tax_entity_id' => $entity->id]);

        $profile->grants()->create(['user_id' => $owner->id, 'grant_level' => 'owner']);

        if ($grantee !== null) {
            $profile->grants()->create(['user_id' => $grantee->id, 'grant_level' => $level]);
        }

        return $profile;
    }
}
