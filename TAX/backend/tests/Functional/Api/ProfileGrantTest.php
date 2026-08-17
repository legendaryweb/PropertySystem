<?php

namespace Tests\Functional\Api;

use App\Models\TaxEntity;
use App\Models\TaxProfile;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

/**
 * Phase 6.1 — issuing and revoking profile access grants (K §3.2).
 */
class ProfileGrantTest extends FunctionalTestCase
{
    #[Test]
    public function an_owner_can_issue_a_grant(): void
    {
        $owner = User::factory()->create();
        $grantee = User::factory()->create();
        $profile = $this->ownedProfile($owner);

        Sanctum::actingAs($owner);

        $this->postJson("/api/v1/tax-profiles/{$profile->id}/grants", [
            'user_id' => $grantee->id,
            'grant_level' => 'admin',
        ])->assertCreated()
            ->assertJsonPath('data.grant_level', 'admin');

        $this->assertDatabaseHas('profile_grants', [
            'tax_profile_id' => $profile->id,
            'user_id' => $grantee->id,
            'grant_level' => 'admin',
        ]);
    }

    #[Test]
    public function an_admin_can_issue_a_non_owner_grant(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $grantee = User::factory()->create();
        $profile = $this->ownedProfile($owner, $admin, 'admin');

        Sanctum::actingAs($admin);

        $this->postJson("/api/v1/tax-profiles/{$profile->id}/grants", [
            'user_id' => $grantee->id,
            'grant_level' => 'view',
        ])->assertCreated();
    }

    #[Test]
    public function a_non_admin_cannot_issue_grants(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $grantee = User::factory()->create();
        $profile = $this->ownedProfile($owner, $viewer, 'view');

        Sanctum::actingAs($viewer);

        $this->postJson("/api/v1/tax-profiles/{$profile->id}/grants", [
            'user_id' => $grantee->id,
            'grant_level' => 'view',
        ])->assertForbidden();
    }

    #[Test]
    public function reissuing_a_grant_updates_its_level_idempotently(): void
    {
        $owner = User::factory()->create();
        $grantee = User::factory()->create();
        $profile = $this->ownedProfile($owner);

        Sanctum::actingAs($owner);

        $this->postJson("/api/v1/tax-profiles/{$profile->id}/grants", [
            'user_id' => $grantee->id,
            'grant_level' => 'view',
        ])->assertCreated();

        // The (tax_profile_id, user_id) pair is unique; reissuing promotes.
        $this->postJson("/api/v1/tax-profiles/{$profile->id}/grants", [
            'user_id' => $grantee->id,
            'grant_level' => 'admin',
        ])->assertOk()
            ->assertJsonPath('data.grant_level', 'admin');

        $this->assertDatabaseHas('profile_grants', [
            'tax_profile_id' => $profile->id,
            'user_id' => $grantee->id,
            'grant_level' => 'admin',
        ]);
    }

    #[Test]
    public function the_last_owner_grant_cannot_be_revoked(): void
    {
        $owner = User::factory()->create();
        $profile = $this->ownedProfile($owner);

        Sanctum::actingAs($owner);

        $this->deleteJson("/api/v1/tax-profiles/{$profile->id}/grants/{$owner->id}")
            ->assertStatus(409)
            ->assertJsonPath('code', 'conflict');

        $this->assertDatabaseHas('profile_grants', [
            'tax_profile_id' => $profile->id,
            'user_id' => $owner->id,
            'grant_level' => 'owner',
        ]);
    }

    private function ownedProfile(User $owner, ?User $extra = null, string $extraLevel = 'view'): TaxProfile
    {
        $entity = TaxEntity::factory()->create(['created_by' => $owner->id]);
        $profile = TaxProfile::factory()->create(['tax_entity_id' => $entity->id]);

        $profile->grants()->create(['user_id' => $owner->id, 'grant_level' => 'owner']);

        if ($extra !== null) {
            $profile->grants()->create(['user_id' => $extra->id, 'grant_level' => $extraLevel]);
        }

        return $profile;
    }
}
