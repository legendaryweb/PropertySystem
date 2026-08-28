<?php

namespace Tests\Functional\Api;

use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\FunctionalTestCase;

/**
 * L §2.4 — five isolation assertions over real HTTP.
 */
class GrantIsolationTest extends FunctionalTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function a_user_cannot_read_or_write_an_ungranted_entity(): void
    {
        $owner = $this->ownerWithEntity();
        $other = User::factory()->create();

        Sanctum::actingAs($other);

        $this->getJson("/api/v1/ownership-entities/{$owner['entity']->id}")->assertNotFound();
        $this->patchJson("/api/v1/ownership-entities/{$owner['entity']->id}", [
            'legal_name' => 'Hijacked',
        ])->assertNotFound();
        $this->getJson('/api/v1/ownership-entities')->assertOk()->assertJsonCount(0, 'data');
    }

    #[Test]
    public function a_grant_can_be_issued_by_email(): void
    {
        $owner = $this->ownerWithEntity();
        $viewer = User::factory()->create(['email' => 'viewer@pmd.local']);

        Sanctum::actingAs($owner['user']);
        $this->postJson("/api/v1/ownership-entities/{$owner['entity']->id}/grants", [
            'email' => 'viewer@pmd.local',
            'grant_level' => 'view',
        ])->assertOk();

        Sanctum::actingAs($viewer);
        $this->getJson("/api/v1/ownership-entities/{$owner['entity']->id}")
            ->assertOk()
            ->assertJsonPath('data.grant_level', 'view');
    }

    #[Test]
    public function a_revoked_grant_takes_effect_immediately(): void
    {
        $owner = $this->ownerWithEntity();
        $viewer = User::factory()->create();

        Sanctum::actingAs($owner['user']);
        $this->postJson("/api/v1/ownership-entities/{$owner['entity']->id}/grants", [
            'user_id' => $viewer->id,
            'grant_level' => 'view',
        ])->assertOk();

        Sanctum::actingAs($viewer);
        $this->getJson("/api/v1/ownership-entities/{$owner['entity']->id}")->assertOk();

        Sanctum::actingAs($owner['user']);
        $this->deleteJson("/api/v1/ownership-entities/{$owner['entity']->id}/grants/{$viewer->id}")->assertOk();

        Sanctum::actingAs($viewer);
        $this->getJson("/api/v1/ownership-entities/{$owner['entity']->id}")->assertNotFound();
    }

    #[Test]
    public function a_cross_entity_aggregate_fails_closed_without_integrate(): void
    {
        $personal = $this->ownerWithEntity('personal', 'Personal');
        $business = $this->ownerWithEntity('company', "Buckley's Dynasty");
        $business['entity']->grants()->create([
            'user_id' => $personal['user']->id,
            'grant_level' => 'view',
        ]);

        Sanctum::actingAs($personal['user']);

        $this->getJson("/api/v1/ownership-entities/{$personal['entity']->id}/portfolio?entities={$personal['entity']->id},{$business['entity']->id}")
            ->assertForbidden()
            ->assertJsonPath('code', 'entity_scope_violation');
    }

    #[Test]
    public function an_integrate_grant_allows_the_cross_entity_aggregate_and_names_every_entity(): void
    {
        $personal = $this->ownerWithEntity('personal', 'Personal');
        $business = $this->ownerWithEntity('company', "Buckley's Dynasty");
        $business['entity']->grants()->create([
            'user_id' => $personal['user']->id,
            'grant_level' => 'integrate',
        ]);

        Sanctum::actingAs($personal['user']);

        $this->getJson("/api/v1/ownership-entities/{$personal['entity']->id}/portfolio?entities={$personal['entity']->id},{$business['entity']->id}")
            ->assertOk()
            ->assertJsonPath('data.included_entities.0.id', $personal['entity']->id)
            ->assertJsonPath('data.included_entities.1.id', $business['entity']->id);
    }

    #[Test]
    public function no_ungranted_entity_appears_on_any_pagination_page(): void
    {
        $owner = $this->ownerWithEntity();
        $viewer = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->ownerWithEntity('company', "Hidden {$i}");
        }

        Sanctum::actingAs($owner['user']);
        $this->postJson("/api/v1/ownership-entities/{$owner['entity']->id}/grants", [
            'user_id' => $viewer->id,
            'grant_level' => 'view',
        ])->assertOk();

        Sanctum::actingAs($viewer);
        $seen = [];
        $page = 1;
        do {
            $response = $this->getJson("/api/v1/ownership-entities?paginate=1&per_page=2&page={$page}")->assertOk();
            foreach ($response->json('data') as $row) {
                $seen[] = $row['id'];
            }
            $lastPage = $response->json('meta.last_page');
            $page++;
        } while ($page <= $lastPage);

        $this->assertSame([$owner['entity']->id], $seen);
    }

    #[Test]
    public function properties_do_not_mix_personal_and_business_without_an_entity_filter(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);

        $this->getJson('/api/v1/properties')
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed');
    }

    #[Test]
    public function the_owner_can_transfer_and_can_delete_an_empty_entity(): void
    {
        $owner = $this->ownerWithEntity();
        $successor = User::factory()->create(['email' => 'successor@pmd.local']);
        $empty = $this->ownerWithEntity('company', 'Empty Co');

        Sanctum::actingAs($owner['user']);
        $this->postJson("/api/v1/ownership-entities/{$owner['entity']->id}/transfer", [
            'email' => 'successor@pmd.local',
        ])->assertOk();

        Sanctum::actingAs($successor);
        $this->getJson("/api/v1/ownership-entities/{$owner['entity']->id}")
            ->assertOk()
            ->assertJsonPath('data.grant_level', 'owner');

        Sanctum::actingAs($owner['user']);
        $this->getJson("/api/v1/ownership-entities/{$owner['entity']->id}")
            ->assertOk()
            ->assertJsonPath('data.grant_level', 'admin');

        Sanctum::actingAs($empty['user']);
        $this->deleteJson("/api/v1/ownership-entities/{$empty['entity']->id}")->assertOk();
        $this->getJson("/api/v1/ownership-entities/{$empty['entity']->id}")->assertNotFound();
    }
}
