<?php

namespace Tests\Feature;

use App\Domain\Knowledge\TimelineEventType;
use App\Models\ListingPricePoint;
use App\Models\Property;
use App\Models\TimelineEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PriceHistoryTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_records_price_on_property_creation(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/properties', [
            'address' => '123 Test Street',
            'listing_price' => 1_500_000,
        ]);

        $response->assertCreated();
        $property = Property::query()->where('address', '123 Test Street')->first();

        $this->assertDatabaseHas('listing_price_points', [
            'property_id' => $property->id,
            'user_id' => $user->id,
            'amount' => '1500000.00',
            'currency' => 'ZAR',
        ]);

        $timeline = TimelineEvent::query()
            ->where('entity_type', 'property')
            ->where('entity_id', $property->id)
            ->where('event_type', TimelineEventType::PropertyListed->value)
            ->first();

        $this->assertNotNull($timeline);
        $this->assertEquals('1500000.00', $timeline->payload['listing_price']);
        $this->assertArrayHasKey('price_point_id', $timeline->payload);
    }

    #[Test]
    public function it_records_price_change_on_update(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $property = Property::query()->create([
            'user_id' => $user->id,
            'address' => '456 Test Avenue',
            'listing_price' => 2_000_000,
        ]);

        ListingPricePoint::query()->create([
            'property_id' => $property->id,
            'user_id' => $user->id,
            'amount' => 2_000_000,
            'currency' => 'ZAR',
            'observed_at' => now(),
        ]);

        $response = $this->patchJson("/api/v1/properties/{$property->id}", [
            'listing_price' => 1_850_000,
        ]);

        $response->assertOk();

        $pricePoints = ListingPricePoint::query()
            ->where('property_id', $property->id)
            ->orderBy('observed_at')
            ->get();

        $this->assertCount(2, $pricePoints);
        $this->assertEquals('2000000.00', $pricePoints[0]->amount);
        $this->assertEquals('1850000.00', $pricePoints[1]->amount);
        $this->assertEquals('2000000.00', $pricePoints[1]->previous_amount);
    }

    #[Test]
    public function it_creates_price_reduced_timeline_event(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $property = Property::query()->create([
            'user_id' => $user->id,
            'address' => '789 Test Road',
            'listing_price' => 2_500_000,
        ]);

        ListingPricePoint::query()->create([
            'property_id' => $property->id,
            'user_id' => $user->id,
            'amount' => 2_500_000,
            'currency' => 'ZAR',
            'observed_at' => now(),
        ]);

        $this->patchJson("/api/v1/properties/{$property->id}", [
            'listing_price' => 2_300_000,
        ]);

        $timeline = TimelineEvent::query()
            ->where('entity_type', 'property')
            ->where('entity_id', $property->id)
            ->where('event_type', TimelineEventType::PriceReduced->value)
            ->first();

        $this->assertNotNull($timeline);
        $this->assertEquals('2300000.00', $timeline->payload['listing_price']);
        $this->assertEquals('2500000.00', $timeline->payload['previous_listing_price']);
    }

    #[Test]
    public function it_creates_price_increased_timeline_event(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $property = Property::query()->create([
            'user_id' => $user->id,
            'address' => '321 Test Lane',
            'listing_price' => 1_800_000,
        ]);

        ListingPricePoint::query()->create([
            'property_id' => $property->id,
            'user_id' => $user->id,
            'amount' => 1_800_000,
            'currency' => 'ZAR',
            'observed_at' => now(),
        ]);

        $this->patchJson("/api/v1/properties/{$property->id}", [
            'listing_price' => 1_950_000,
        ]);

        $timeline = TimelineEvent::query()
            ->where('entity_type', 'property')
            ->where('entity_id', $property->id)
            ->where('event_type', TimelineEventType::PriceIncreased->value)
            ->first();

        $this->assertNotNull($timeline);
        $this->assertEquals('1950000.00', $timeline->payload['listing_price']);
        $this->assertEquals('1800000.00', $timeline->payload['previous_listing_price']);
    }

    #[Test]
    public function it_returns_chronological_price_history(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $property = Property::query()->create([
            'user_id' => $user->id,
            'address' => '999 Test Boulevard',
            'listing_price' => 3_000_000,
        ]);

        ListingPricePoint::query()->create([
            'property_id' => $property->id,
            'user_id' => $user->id,
            'amount' => 3_000_000,
            'currency' => 'ZAR',
            'observed_at' => now()->subMonths(6),
        ]);

        ListingPricePoint::query()->create([
            'property_id' => $property->id,
            'user_id' => $user->id,
            'amount' => 2_800_000,
            'currency' => 'ZAR',
            'observed_at' => now()->subMonths(3),
            'previous_amount' => 3_000_000,
        ]);

        ListingPricePoint::query()->create([
            'property_id' => $property->id,
            'user_id' => $user->id,
            'amount' => 2_650_000,
            'currency' => 'ZAR',
            'observed_at' => now(),
            'previous_amount' => 2_800_000,
        ]);

        $response = $this->getJson("/api/v1/properties/{$property->id}/price-history");

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.amount', '3000000.00')
            ->assertJsonPath('data.1.amount', '2800000.00')
            ->assertJsonPath('data.1.previous_amount', '3000000.00')
            ->assertJsonPath('data.2.amount', '2650000.00')
            ->assertJsonPath('data.2.previous_amount', '2800000.00');
    }

    #[Test]
    public function it_does_not_create_duplicate_price_point_for_same_price(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $property = Property::query()->create([
            'user_id' => $user->id,
            'address' => '111 Test Circle',
            'listing_price' => 1_600_000,
        ]);

        ListingPricePoint::query()->create([
            'property_id' => $property->id,
            'user_id' => $user->id,
            'amount' => 1_600_000,
            'currency' => 'ZAR',
            'observed_at' => now(),
        ]);

        $this->patchJson("/api/v1/properties/{$property->id}", [
            'listing_price' => 1_600_000,
        ]);

        $pricePoints = ListingPricePoint::query()
            ->where('property_id', $property->id)
            ->get();

        $this->assertCount(1, $pricePoints);
    }

    #[Test]
    public function it_enforces_ownership_for_price_history_endpoint(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $property = Property::query()->create([
            'user_id' => $user1->id,
            'address' => '222 Test Way',
            'listing_price' => 2_200_000,
        ]);

        Sanctum::actingAs($user2);

        $response = $this->getJson("/api/v1/properties/{$property->id}/price-history");

        $response->assertForbidden();
    }
}
