<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function search_returns_matching_properties_via_sql_fallback(): void
    {
        // Force the OpenSearch client to fail so the SQL fallback answers the query.
        Http::fake(fn () => Http::response([], 503));

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        Property::query()->create(['user_id' => $user->id, 'address' => '12 Lighthouse Crescent']);
        Property::query()->create(['user_id' => $user->id, 'address' => '8 Harbour View']);

        $this->getJson('/api/v1/search?q=Lighthouse')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.entity_type', 'property')
            ->assertJsonPath('data.0.address', '12 Lighthouse Crescent');
    }

    #[Test]
    public function search_without_query_returns_properties(): void
    {
        Http::fake(fn () => Http::response([], 503));

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        Property::query()->create(['user_id' => $user->id, 'address' => '1 Broad Street']);

        $this->getJson('/api/v1/search')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
