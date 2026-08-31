<?php

namespace Tests\Functional\Api;

use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\FunctionalTestCase;

class ApiContractTest extends FunctionalTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function empty_ownership_entity_list_is_ok_with_an_empty_data_array(): void
    {
        Sanctum::actingAs(User::factory()->create(['is_admin' => true]));

        $this->getJson('/api/v1/ownership-entities')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonCount(0, 'data');
    }

    #[Test]
    public function cookie_session_admin_with_no_grants_gets_an_empty_list_not_forbidden(): void
    {
        User::factory()->admin()->create([
            'email' => 'darren@astron.co.za',
            'password' => 'password',
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'darren@astron.co.za',
            'password' => 'password',
        ])->assertOk();

        $login->assertJsonPath('user.email', 'darren@astron.co.za');
        $login->assertJsonMissingPath('token');
        $login->assertJsonMissingPath('plainTextToken');

        $this->getJson('/api/v1/auth/user')
            ->assertOk()
            ->assertJsonPath('data.email', 'darren@astron.co.za');

        $this->getJson('/api/v1/ownership-entities')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonCount(0, 'data')
            ->assertJsonMissingPath('code');
    }

    #[Test]
    public function cookie_session_cannot_see_another_users_entity_by_id(): void
    {
        $owner = $this->ownerWithEntity();
        User::factory()->admin()->create([
            'email' => 'darren@astron.co.za',
            'password' => 'password',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'darren@astron.co.za',
            'password' => 'password',
        ])->assertOk();

        $this->getJson("/api/v1/ownership-entities/{$owner['entity']->id}")
            ->assertNotFound()
            ->assertJsonPath('code', 'not_found');
    }

    #[Test]
    public function list_returns_full_set_by_default(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        for ($i = 2; $i <= 5; $i++) {
            $this->postJson('/api/v1/ownership-entities', [
                'kind' => 'company',
                'legal_name' => "Entity {$i}",
            ])->assertCreated();
        }

        $response = $this->getJson('/api/v1/ownership-entities')->assertOk();
        $response->assertJsonCount(5, 'data');
        $response->assertJsonMissingPath('meta');
        $response->assertJsonMissingPath('links');
    }

    #[Test]
    public function list_paginates_behind_opt_in_flag(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        for ($i = 2; $i <= 5; $i++) {
            $this->postJson('/api/v1/ownership-entities', [
                'kind' => 'company',
                'legal_name' => "Entity {$i}",
            ])->assertCreated();
        }

        $this->getJson('/api/v1/ownership-entities?paginate=1&per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonStructure(['links' => ['first', 'last', 'prev', 'next']]);
    }

    #[Test]
    public function per_page_is_capped_at_200(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);

        $this->getJson('/api/v1/ownership-entities?paginate=1&per_page=9999')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 200);
    }

    #[Test]
    public function missing_resource_returns_not_found_envelope(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/ownership-entities/00000000-0000-0000-0000-000000000000')
            ->assertNotFound()
            ->assertJsonPath('message', 'Not found.')
            ->assertJsonPath('code', 'not_found');
    }

    #[Test]
    public function validation_failure_returns_validation_envelope(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/ownership-entities', [])
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonStructure(['message', 'code', 'errors']);
    }

    #[Test]
    public function unauthenticated_request_returns_unauthenticated_envelope(): void
    {
        $this->getJson('/api/v1/ownership-entities')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'unauthenticated')
            ->assertJsonStructure(['message', 'code']);
    }

    #[Test]
    public function malformed_json_returns_invalid_json_envelope_not_a_field_error(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->call(
            'POST',
            '/api/v1/ownership-entities',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
            ],
            content: '{"kind":"personal","legal_name":,}',
        )
            ->assertStatus(400)
            ->assertJsonPath('code', 'invalid_json')
            ->assertJsonPath('message', 'The request body is not valid JSON.')
            ->assertJsonMissingPath('errors');
    }
}
