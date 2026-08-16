<?php

namespace Tests\Feature;

use App\Contracts\GeocoderInterface;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Phase 2.6 — spatial radius filter (G7) and geocoding (G8).
 *
 * On PostgreSQL the `near` filter runs `ST_DWithin` against the PostGIS
 * `location` column; on SQLite it falls back to a latitude/longitude bounding
 * box, so these tests exercise the fallback path.
 */
class SpatialTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function near_filter_returns_only_properties_within_radius(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->createProperty($user, 'Centre', 0.0, 0.0);
        $this->createProperty($user, 'Near', 0.01, 0.01);
        $this->createProperty($user, 'Far', 1.0, 1.0);

        $response = $this->getJson('/api/v1/properties?near=0,0,5')->assertOk();

        $addresses = collect($response->json('data'))->pluck('address')->all();

        $this->assertContains('Centre', $addresses);
        $this->assertContains('Near', $addresses);
        $this->assertNotContains('Far', $addresses);
    }

    #[Test]
    public function near_filter_includes_all_properties_within_a_wide_radius(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->createProperty($user, 'Centre', 0.0, 0.0);
        $this->createProperty($user, 'Far', 1.0, 1.0);

        $this->getJson('/api/v1/properties?near=0,0,10000')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    #[Test]
    public function malformed_near_returns_validation_error(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/properties?near=not-a-coordinate')
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors('near');
    }

    #[Test]
    public function zero_radius_returns_validation_error(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/properties?near=0,0,0')
            ->assertStatus(422)
            ->assertJsonValidationErrors('near');
    }

    #[Test]
    public function store_geocodes_address_when_coordinates_are_missing(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->app->instance(GeocoderInterface::class, new class implements GeocoderInterface
        {
            public function geocode(string $address): ?array
            {
                return ['latitude' => 26.0, 'longitude' => 28.0];
            }
        });

        $this->postJson('/api/v1/properties', [
            'address' => '1 Test Street, Centurion',
        ])->assertCreated()
            ->assertJsonPath('data.latitude', '26.0000000')
            ->assertJsonPath('data.longitude', '28.0000000');
    }

    #[Test]
    public function store_leaves_coordinates_null_when_geocoder_resolves_nothing(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/properties', [
            'address' => '1 Test Street, Centurion',
        ])->assertCreated()
            ->assertJsonPath('data.latitude', null)
            ->assertJsonPath('data.longitude', null);
    }

    private function createProperty(User $user, string $address, float $latitude, float $longitude): void
    {
        Property::query()->create([
            'user_id' => $user->id,
            'address' => $address,
            'latitude' => $latitude,
            'longitude' => $longitude,
        ]);
    }
}
