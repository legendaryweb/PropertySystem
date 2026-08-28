<?php

namespace Tests\Functional\Api;

use App\Models\Property;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

class ApiContractTest extends FunctionalTestCase
{
    private function seedProperties(User $user, int $count = 5): void
    {
        for ($i = 1; $i <= $count; $i++) {
            Property::query()->create([
                'user_id' => $user->id,
                'address' => "{$i} Contract Road",
            ]);
        }
    }

    #[Test]
    public function list_returns_full_set_by_default(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->seedProperties($user, 5);

        $response = $this->getJson('/api/v1/properties')->assertOk();

        $response->assertJsonCount(5, 'data');
        $response->assertJsonMissingPath('meta');
        $response->assertJsonMissingPath('links');
    }

    #[Test]
    public function list_paginates_behind_opt_in_flag(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->seedProperties($user, 5);

        $this->getJson('/api/v1/properties?paginate=1&per_page=2')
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
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->seedProperties($user, 5);

        $this->getJson('/api/v1/properties?paginate=1&per_page=9999')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 200);
    }

    #[Test]
    public function missing_resource_returns_not_found_envelope(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/properties/999999')
            ->assertNotFound()
            ->assertJsonPath('message', 'Not found.')
            ->assertJsonPath('code', 'not_found');
    }

    #[Test]
    public function validation_failure_returns_validation_envelope(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/properties', [])
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonStructure(['message', 'code', 'errors']);
    }

    #[Test]
    public function unauthenticated_request_returns_unauthenticated_envelope(): void
    {
        $this->getJson('/api/v1/properties')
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
            '/api/v1/suburbs',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
            ],
            content: '{"name":"Doringkloof","municipality_id":,}',
        )
            ->assertStatus(400)
            ->assertJsonPath('code', 'invalid_json')
            ->assertJsonPath('message', 'The request body is not valid JSON.')
            ->assertJsonMissingPath('errors');
    }
}
