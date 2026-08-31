<?php

namespace Tests\Functional\Api;

use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\FunctionalTestCase;

class ServiceTokenTest extends FunctionalTestCase
{
    use CreatesGrantedEntity;

    /**
     * @param  list<string>  $abilities
     */
    private function bearer(User $user, array $abilities): string
    {
        return $user->createToken('test', $abilities)->plainTextToken;
    }

    #[Test]
    public function a_pmd_read_token_is_rejected_by_write(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['pmd:read']))
            ->postJson('/api/v1/ownership-entities', ['kind' => 'personal', 'legal_name' => 'Blocked'])
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden')
            ->assertJsonPath('message', 'Missing required ability.');
    }

    #[Test]
    public function a_pmd_write_token_can_create_an_entity(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['pmd:write']))
            ->postJson('/api/v1/ownership-entities', ['kind' => 'personal', 'legal_name' => 'Service Personal'])
            ->assertCreated();
    }

    #[Test]
    public function a_pmd_read_token_can_list_entities(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['pmd:read']))
            ->getJson('/api/v1/ownership-entities')
            ->assertOk();
    }

    #[Test]
    public function a_token_without_abilities_cannot_read(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, []))
            ->getJson('/api/v1/ownership-entities')
            ->assertForbidden();
    }

    #[Test]
    public function a_human_session_is_not_ability_scoped(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/ownership-entities', [
            'kind' => 'personal',
            'legal_name' => 'Session Personal',
        ])->assertCreated();
    }

    #[Test]
    public function a_cookie_login_does_not_need_pmd_read_to_list_entities(): void
    {
        $user = User::factory()->admin()->create([
            'email' => 'admin@pmd.local',
            'password' => 'password',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->assertJsonMissingPath('token');

        $this->getJson('/api/v1/ownership-entities')
            ->assertOk()
            ->assertJsonPath('data', []);
    }

    #[Test]
    public function hermes_ingest_cannot_confirm_a_proposed_record(): void
    {
        $world = $this->ownerWithEntity();
        $token = $this->bearer($world['user'], ['pmd:ingest']);

        $create = $this->withToken($token)
            ->postJson('/api/v1/proposed-records', [
                'ownership_entity_id' => $world['entity']->id,
                'entity' => 'expense',
                'payload' => [
                    'category' => 'levy',
                    'amount_cents' => 185_000,
                    'occurred_on' => '2026-01-07',
                ],
            ])
            ->assertCreated();

        $id = $create->json('data.id');

        $this->withToken($token)
            ->postJson("/api/v1/proposed-records/{$id}/confirm")
            ->assertForbidden();
    }
}
