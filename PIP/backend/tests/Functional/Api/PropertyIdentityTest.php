<?php

namespace Tests\Feature;

use App\Models\ListingPricePoint;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Phase 2.4 — property identity and ingest deduplication (roadmap G5, G16).
 */
class PropertyIdentityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function listingPayload(array $overrides = []): array
    {
        return array_merge([
            'type' => 'property_listing',
            'address' => 'Unit 12, Die Hoewes Park, Centurion',
            'erf_number' => '1234',
            'scheme_name' => 'Die Hoewes Park',
            'scheme_number' => 'SS123/2005',
            'unit_number' => '12',
            'external_source' => 'property24',
            'external_id' => 'P24-998877',
            'listing_price' => 1_100_000,
        ], $overrides);
    }

    #[Test]
    public function it_creates_one_property_when_the_same_listing_is_ingested_twice(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $first = $this->postJson('/api/v1/ingest', $this->listingPayload());
        $second = $this->postJson('/api/v1/ingest', $this->listingPayload());

        $first->assertCreated();
        $second->assertCreated();

        $this->assertFalse($first->json('data.deduplicated'));
        $this->assertTrue($second->json('data.deduplicated'));
        $this->assertSame($first->json('data.property_id'), $second->json('data.property_id'));

        $this->assertSame(1, Property::query()->count());
        $this->assertSame(1, ListingPricePoint::query()->count());
    }

    #[Test]
    public function it_appends_one_price_point_when_the_listing_price_changes(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/ingest', $this->listingPayload())->assertCreated();
        $this->postJson('/api/v1/ingest', $this->listingPayload([
            'listing_price' => 1_050_000,
        ]))->assertCreated();

        $this->assertSame(1, Property::query()->count());

        $property = Property::query()->first();
        $this->assertSame('1050000.00', $property->listing_price);

        $amounts = ListingPricePoint::query()
            ->where('property_id', $property->id)
            ->orderBy('id')
            ->pluck('amount')
            ->all();

        $this->assertSame(['1100000.00', '1050000.00'], $amounts);
    }

    #[Test]
    public function it_does_not_deduplicate_listings_without_external_identifiers(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $payload = $this->listingPayload();
        unset($payload['external_source'], $payload['external_id']);

        $this->postJson('/api/v1/ingest', $payload)->assertCreated();
        $this->postJson('/api/v1/ingest', $payload)->assertCreated();

        // Without identifiers there is nothing safe to match on, so two rows is
        // the correct outcome — matching on address would guess (deliverable E §2.2).
        $this->assertSame(2, Property::query()->count());
    }

    #[Test]
    public function it_keeps_listings_from_different_sources_separate(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/ingest', $this->listingPayload())->assertCreated();
        $this->postJson('/api/v1/ingest', $this->listingPayload([
            'external_source' => 'privateproperty',
        ]))->assertCreated();

        $this->assertSame(2, Property::query()->count());
    }

    #[Test]
    public function it_preserves_existing_values_when_a_later_listing_omits_them(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/ingest', $this->listingPayload())->assertCreated();

        $sparse = $this->listingPayload();
        unset($sparse['erf_number'], $sparse['scheme_number']);
        $this->postJson('/api/v1/ingest', $sparse)->assertCreated();

        $property = Property::query()->first();

        $this->assertSame('1234', $property->erf_number);
        $this->assertSame('SS123/2005', $property->scheme_number);
    }

    #[Test]
    public function it_mints_a_registry_issued_property_uid_on_creation(): void
    {
        $user = User::factory()->create();

        $property = Property::query()->create([
            'user_id' => $user->id,
            'address' => '1 Test Road',
        ]);

        $this->assertNotNull($property->property_uid);
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            $property->property_uid,
        );
    }

    #[Test]
    public function it_gives_every_property_a_distinct_uid(): void
    {
        $user = User::factory()->create();

        $uids = collect(range(1, 3))
            ->map(fn (int $i) => Property::query()->create([
                'user_id' => $user->id,
                'address' => "{$i} Test Road",
            ])->property_uid);

        $this->assertCount(3, $uids->unique());
    }

    #[Test]
    public function it_exposes_identity_columns_but_withholds_the_property_uid(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $create = $this->postJson('/api/v1/properties', [
            'address' => 'Unit 5, Highveld Estate',
            'erf_number' => '777',
            'scheme_name' => 'Highveld Estate',
            'unit_number' => '5',
            'external_source' => 'property24',
            'external_id' => 'P24-111222',
        ]);

        $create->assertCreated();
        $create->assertJsonPath('data.erf_number', '777');
        $create->assertJsonPath('data.unit_number', '5');
        $create->assertJsonPath('data.external_id', 'P24-111222');

        // Withheld until the registry is live — a consumer must not cache a
        // provisional uid that Phase 3.1 may rewrite (deliverable E, E-Q2).
        $create->assertJsonMissingPath('data.property_uid');
    }

    #[Test]
    public function it_rejects_an_external_id_without_its_source(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/properties', [
            'address' => 'Unit 9, Somewhere',
            'external_id' => 'P24-333444',
        ])->assertStatus(422)->assertJsonValidationErrors('external_source');
    }
}
