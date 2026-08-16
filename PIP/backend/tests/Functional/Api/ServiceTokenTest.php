<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Phase 3.2 — service-to-service tokens with ability scopes (deliverable D §4.2).
 *
 * The acceptance criterion is that a token holding only `pip:read` receives 403
 * from `POST /api/v1/ingest`. This suite also pins the human/machine split:
 * humans authenticate by session cookie and are not ability-scoped, machines
 * authenticate by bearer token and are scoped to the abilities they were issued.
 */
class ServiceTokenTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  list<string>  $abilities
     */
    private function bearer(User $user, array $abilities): string
    {
        return $user->createToken('test', $abilities)->plainTextToken;
    }

    #[Test]
    public function a_pip_read_token_is_rejected_by_ingest(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['pip:read']))
            ->postJson('/api/v1/ingest', ['type' => 'manual_note'])
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden')
            ->assertJsonPath('message', 'Missing required ability.');
    }

    #[Test]
    public function a_pip_ingest_token_can_ingest(): void
    {
        Queue::fake();

        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['pip:ingest']))
            ->postJson('/api/v1/ingest', [
                'type' => 'property_listing',
                'address' => '2 Service Lane',
                'listing_price' => 1_250_000,
                'external_source' => 'portal',
                'external_id' => 'svc-42',
            ])
            ->assertCreated();
    }

    #[Test]
    public function a_pip_read_token_can_read_pip_data(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['pip:read']))
            ->getJson('/api/v1/properties')
            ->assertOk();
    }

    #[Test]
    public function a_token_without_abilities_cannot_read(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, []))
            ->getJson('/api/v1/properties')
            ->assertForbidden();
    }

    #[Test]
    public function a_pip_read_token_cannot_write_directly(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['pip:read']))
            ->postJson('/api/v1/properties', ['address' => '1 Direct Write'])
            ->assertForbidden();
    }

    #[Test]
    public function a_registry_resolve_token_can_resolve(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['registry:resolve']))
            ->postJson('/registry/resolve', ['address' => '1 Resolve Road'])
            ->assertOk()
            ->assertJsonPath('data.resolved_by', 'new');
    }

    #[Test]
    public function a_pip_read_token_cannot_resolve(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['pip:read']))
            ->postJson('/registry/resolve', ['address' => '1 Resolve Road'])
            ->assertForbidden();
    }

    #[Test]
    public function a_session_human_is_not_ability_scoped(): void
    {
        Queue::fake();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/ingest', [
            'type' => 'property_listing',
            'address' => '3 Human Lane',
            'listing_price' => 900_000,
            'external_source' => 'portal',
            'external_id' => 'human-1',
        ])->assertCreated();
    }

    #[Test]
    public function the_service_token_command_issues_a_scoped_non_admin_token(): void
    {
        $this->artisan('service:token', ['consumer' => 'hermes'])->assertSuccessful();

        $user = User::query()->where('email', 'hermes@service.local')->firstOrFail();

        $this->assertFalse($user->is_admin);
        $this->assertFalse($user->is_active); // token-only: no password/session login

        $this->assertCount(1, $user->tokens);
        $this->assertSame(['pip:read', 'pip:ingest'], $user->tokens->first()->abilities);
    }

    #[Test]
    public function the_service_token_command_rotates_the_previous_token(): void
    {
        $this->artisan('service:token', ['consumer' => 'pmd'])->assertSuccessful();
        $this->artisan('service:token', ['consumer' => 'pmd'])->assertSuccessful();

        $user = User::query()->where('email', 'pmd@service.local')->firstOrFail();

        $this->assertCount(1, $user->tokens);
        $this->assertSame(['pip:read', 'registry:resolve'], $user->tokens->first()->abilities);
    }

    #[Test]
    public function the_service_token_command_rejects_an_unknown_consumer(): void
    {
        $this->artisan('service:token', ['consumer' => 'bogus'])
            ->expectsOutputToContain('Unknown consumer')
            ->assertFailed();
    }
}
