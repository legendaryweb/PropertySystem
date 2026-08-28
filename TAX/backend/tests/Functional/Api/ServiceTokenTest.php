<?php

namespace Tests\Functional\Api;

use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

/**
 * Phase 6.0 — service-to-service tokens with ability scopes (D §4.2).
 *
 * The acceptance criterion is that a token holding only `tax:read` receives 403
 * from a mutation route. This suite also pins the human/machine split: humans
 * authenticate by session cookie and are not ability-scoped, machines
 * authenticate by bearer token and are scoped to the abilities they were issued.
 */
class ServiceTokenTest extends FunctionalTestCase
{
    /**
     * @param  list<string>  $abilities
     */
    private function bearer(User $user, array $abilities): string
    {
        return $user->createToken('test', $abilities)->plainTextToken;
    }

    #[Test]
    public function a_tax_read_token_is_rejected_by_write(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['tax:read']))
            ->postJson('/api/v1/tax-entities', ['type' => 'business', 'name' => 'Blocked Co'])
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden')
            ->assertJsonPath('message', 'Missing required ability.');
    }

    #[Test]
    public function a_tax_write_token_can_create(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['tax:write']))
            ->postJson('/api/v1/tax-entities', ['type' => 'business', 'name' => 'Service Co'])
            ->assertCreated();
    }

    #[Test]
    public function a_tax_read_token_can_read_tax_data(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['tax:read']))
            ->getJson('/api/v1/tax-entities')
            ->assertOk();
    }

    #[Test]
    public function a_token_without_abilities_cannot_read(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, []))
            ->getJson('/api/v1/tax-entities')
            ->assertForbidden();
    }

    #[Test]
    public function a_tax_read_token_cannot_write_directly(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['tax:read']))
            ->postJson('/api/v1/tax-entities', ['type' => 'business', 'name' => 'Direct Write'])
            ->assertForbidden();
    }

    #[Test]
    public function a_session_human_is_not_ability_scoped(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/tax-entities', ['type' => 'personal', 'name' => 'Human Lane'])
            ->assertCreated();
    }

    #[Test]
    public function the_service_token_command_issues_a_scoped_non_admin_token(): void
    {
        $this->artisan('service:token', ['consumer' => 'ds'])->assertSuccessful();

        $user = User::query()->where('email', 'ds@service.local')->firstOrFail();

        $this->assertFalse($user->is_admin);
        $this->assertFalse($user->is_active); // token-only: no password/session login

        $this->assertCount(1, $user->tokens);
        $this->assertSame(['tax:read'], $user->tokens->first()->abilities);
    }

    #[Test]
    public function the_service_token_command_issues_a_pmd_ingest_token(): void
    {
        $this->artisan('service:token', ['consumer' => 'pmd'])->assertSuccessful();

        $user = User::query()->where('email', 'pmd@service.local')->firstOrFail();

        $this->assertFalse($user->is_admin);
        $this->assertSame(['tax:ingest'], $user->tokens->first()->abilities);
    }

    #[Test]
    public function the_service_token_command_rotates_the_previous_token(): void
    {
        $this->artisan('service:token', ['consumer' => 'hermes'])->assertSuccessful();
        $this->artisan('service:token', ['consumer' => 'hermes'])->assertSuccessful();

        $user = User::query()->where('email', 'hermes@service.local')->firstOrFail();

        $this->assertCount(1, $user->tokens);
        $this->assertSame(['tax:read', 'tax:rules:propose'], $user->tokens->first()->abilities);
    }

    #[Test]
    public function the_service_token_command_rejects_an_unknown_consumer(): void
    {
        $this->artisan('service:token', ['consumer' => 'bogus'])
            ->expectsOutputToContain('Unknown consumer')
            ->assertFailed();
    }
}
