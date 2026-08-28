<?php

namespace Tests\Functional\Api;

use App\Models\TaxEntity;
use App\Models\TaxProfile;
use App\Models\TaxYear;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

/**
 * Phase 6.1 — self-service profiles and their access grants (K §3.1, §3.2).
 */
class TaxProfileTest extends FunctionalTestCase
{
    #[Test]
    public function creating_a_profile_makes_the_creator_its_owner(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $entity = TaxEntity::factory()->create(['created_by' => $user->id]);
        $year = TaxYear::factory()->create([
            'label' => '2026/27',
            'start_date' => '2026-03-01',
            'end_date' => '2027-02-28',
        ]);

        $response = $this->postJson('/api/v1/tax-profiles', [
            'tax_entity_id' => $entity->id,
            'tax_year_id' => $year->id,
        ])->assertCreated();

        $profileId = $response->json('data.id');

        // The period dates come from the tax year (no per-company override).
        $response->assertJsonPath('data.is_open', true)
            ->assertJsonPath('data.start_date', '2026-03-01')
            ->assertJsonPath('data.end_date', '2027-02-28')
            ->assertJsonPath('data.tax_year.label', '2026/27')
            ->assertJsonPath('data.entity.name', $entity->name);

        $this->assertDatabaseHas('profile_grants', [
            'tax_profile_id' => $profileId,
            'user_id' => $user->id,
            'grant_level' => 'owner',
        ]);
    }

    #[Test]
    public function a_company_profile_can_override_the_year_dates(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $entity = TaxEntity::factory()->create(['type' => 'business', 'created_by' => $user->id]);
        $year = TaxYear::factory()->create();

        $this->postJson('/api/v1/tax-profiles', [
            'tax_entity_id' => $entity->id,
            'tax_year_id' => $year->id,
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
        ])->assertCreated()
            ->assertJsonPath('data.start_date', '2026-07-01')
            ->assertJsonPath('data.end_date', '2027-06-30');
    }

    #[Test]
    public function a_duplicate_profile_for_the_same_entity_and_year_is_rejected(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $entity = TaxEntity::factory()->create(['created_by' => $user->id]);
        $year = TaxYear::factory()->create();

        $payload = ['tax_entity_id' => $entity->id, 'tax_year_id' => $year->id];

        $this->postJson('/api/v1/tax-profiles', $payload)->assertCreated();
        $this->postJson('/api/v1/tax-profiles', $payload)
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed');
    }

    #[Test]
    public function a_non_owner_cannot_open_a_profile_for_an_invisible_entity(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $entity = TaxEntity::factory()->create(['created_by' => $owner->id]);
        $year = TaxYear::factory()->create();

        Sanctum::actingAs($intruder);

        $this->postJson('/api/v1/tax-profiles', [
            'tax_entity_id' => $entity->id,
            'tax_year_id' => $year->id,
        ])->assertNotFound();
    }

    #[Test]
    public function a_view_grant_holder_cannot_write_the_profile(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();

        $profile = $this->profileGrantedTo($owner, $viewer, 'view');

        Sanctum::actingAs($viewer);

        $this->getJson("/api/v1/tax-profiles/{$profile->id}")->assertOk();
        $this->patchJson("/api/v1/tax-profiles/{$profile->id}", ['is_open' => false])->assertForbidden();
    }

    #[Test]
    public function only_the_owner_can_delete_a_profile(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();

        $profile = $this->profileGrantedTo($owner, $admin, 'admin');

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/v1/tax-profiles/{$profile->id}")
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden');

        $this->assertDatabaseHas('tax_profiles', ['id' => $profile->id]);

        Sanctum::actingAs($owner);

        $this->deleteJson("/api/v1/tax-profiles/{$profile->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Deleted');

        $this->assertDatabaseMissing('tax_profiles', ['id' => $profile->id]);
    }

    private function profileGrantedTo(User $owner, User $grantee, string $level): TaxProfile
    {
        $entity = TaxEntity::factory()->create(['created_by' => $owner->id]);
        $profile = TaxProfile::factory()->create(['tax_entity_id' => $entity->id]);

        $profile->grants()->create(['user_id' => $owner->id, 'grant_level' => 'owner']);
        $profile->grants()->create(['user_id' => $grantee->id, 'grant_level' => $level]);

        return $profile;
    }
}
