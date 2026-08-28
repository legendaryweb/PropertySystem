<?php

namespace Tests\Functional\Api;

use App\Models\TaxEntity;
use App\Models\TaxProfile;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

/**
 * K §3.2 grant-level matrix — each level's allowed operations, proven over
 * real HTTP. Isolation is not "a WHERE clause"; a refactor that drops a
 * capability check must turn a cell of this matrix red.
 */
class GrantLevelMatrixTest extends FunctionalTestCase
{
    /**
     * @return list<array{0: string, 1: string, 2: int}>
     */
    public static function grantMatrix(): array
    {
        return [
            // view: read-only
            ['view', 'show', 200],
            ['view', 'update', 403],
            ['view', 'delete', 403],
            ['view', 'list_grants', 403],
            ['view', 'issue_grant', 403],
            ['view', 'revoke_grant', 403],

            // integrate: read + cross-entity reference (reference asserted separately)
            ['integrate', 'show', 200],
            ['integrate', 'update', 403],
            ['integrate', 'delete', 403],
            ['integrate', 'list_grants', 403],
            ['integrate', 'issue_grant', 403],

            // admin: read/write + grant management; cannot delete the profile
            ['admin', 'show', 200],
            ['admin', 'update', 200],
            ['admin', 'delete', 403],
            ['admin', 'list_grants', 200],
            ['admin', 'issue_grant', 201],
            ['admin', 'revoke_grant', 200],

            // owner: everything, including delete
            ['owner', 'show', 200],
            ['owner', 'update', 200],
            ['owner', 'delete', 200],
            ['owner', 'list_grants', 200],
            ['owner', 'issue_grant', 201],
        ];
    }

    #[Test]
    #[DataProvider('grantMatrix')]
    public function grant_level_allows_only_its_operations(string $level, string $action, int $status): void
    {
        $creator = User::factory()->create();
        $actor = User::factory()->create();
        $other = User::factory()->create();
        $profile = $this->profileFor($creator, $actor, $level);

        // A disposable view grant the actor may try to revoke.
        $revocable = User::factory()->create();
        $profile->grants()->create(['user_id' => $revocable->id, 'grant_level' => 'view']);

        Sanctum::actingAs($actor);

        $response = match ($action) {
            'show' => $this->getJson("/api/v1/tax-profiles/{$profile->id}"),
            'update' => $this->patchJson("/api/v1/tax-profiles/{$profile->id}", ['is_open' => false]),
            'delete' => $this->deleteJson("/api/v1/tax-profiles/{$profile->id}"),
            'list_grants' => $this->getJson("/api/v1/tax-profiles/{$profile->id}/grants"),
            'issue_grant' => $this->postJson("/api/v1/tax-profiles/{$profile->id}/grants", [
                'user_id' => $other->id,
                'grant_level' => 'view',
            ]),
            'revoke_grant' => $this->deleteJson("/api/v1/tax-profiles/{$profile->id}/grants/{$revocable->id}"),
            default => throw new \InvalidArgumentException($action),
        };

        $response->assertStatus($status);

        if ($status === 403) {
            $response->assertJsonPath('code', 'forbidden');
        }

        if ($action === 'delete' && $status === 200) {
            $this->assertDatabaseMissing('tax_profiles', ['id' => $profile->id]);
        }

        if ($action === 'update' && $status === 200) {
            $this->assertDatabaseHas('tax_profiles', ['id' => $profile->id, 'is_open' => false]);
        }

        if ($action === 'issue_grant' && $status === 201) {
            $this->assertDatabaseHas('profile_grants', [
                'tax_profile_id' => $profile->id,
                'user_id' => $other->id,
                'grant_level' => 'view',
            ]);
        }

        if ($action === 'revoke_grant' && $status === 200) {
            $this->assertDatabaseMissing('profile_grants', [
                'tax_profile_id' => $profile->id,
                'user_id' => $revocable->id,
            ]);
        }
    }

    #[Test]
    public function a_second_owner_can_be_revoked_but_the_last_owner_cannot(): void
    {
        $owner = User::factory()->create();
        $coOwner = User::factory()->create();
        $profile = $this->profileFor($owner);
        $profile->grants()->create(['user_id' => $coOwner->id, 'grant_level' => 'owner']);

        Sanctum::actingAs($owner);

        $this->deleteJson("/api/v1/tax-profiles/{$profile->id}/grants/{$coOwner->id}")
            ->assertOk();

        $this->assertDatabaseMissing('profile_grants', [
            'tax_profile_id' => $profile->id,
            'user_id' => $coOwner->id,
        ]);

        $this->deleteJson("/api/v1/tax-profiles/{$profile->id}/grants/{$owner->id}")
            ->assertStatus(409)
            ->assertJsonPath('code', 'conflict')
            ->assertJsonPath('message', 'The last owner grant cannot be revoked.');

        $this->assertDatabaseHas('profile_grants', [
            'tax_profile_id' => $profile->id,
            'user_id' => $owner->id,
            'grant_level' => 'owner',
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
