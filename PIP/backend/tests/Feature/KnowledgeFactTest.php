<?php

namespace Tests\Feature;

use App\Domain\Knowledge\SourceType;
use App\Models\Evidence;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class KnowledgeFactTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_requires_evidence_to_create_a_fact(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $property = Property::query()->create([
            'user_id' => $user->id,
            'address' => '1 Test Street',
        ]);

        $response = $this->postJson('/api/v1/knowledge/facts', [
            'entity_type' => 'property',
            'entity_id' => $property->id,
            'fact_key' => 'listing_price',
            'fact_value' => ['amount' => 1_200_000],
            'evidence_ids' => [],
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_creates_fact_with_evidence(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $property = Property::query()->create([
            'user_id' => $user->id,
            'address' => '2 Test Street',
        ]);

        $evidence = Evidence::query()->create([
            'user_id' => $user->id,
            'source' => 'Listing portal',
            'source_type' => SourceType::Listing,
            'entity_type' => 'property',
            'entity_id' => $property->id,
            'confidence' => 0.8,
        ]);

        $response = $this->postJson('/api/v1/knowledge/facts', [
            'entity_type' => 'property',
            'entity_id' => $property->id,
            'fact_key' => 'listing_price',
            'fact_value' => ['amount' => 1_200_000],
            'evidence_ids' => [$evidence->id],
            'confidence' => 0.85,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.fact_key', 'listing_price');

        $this->assertDatabaseHas('knowledge_facts', [
            'entity_type' => 'property',
            'entity_id' => $property->id,
            'fact_key' => 'listing_price',
        ]);
    }

    #[Test]
    public function it_stores_adjusted_confidence_and_presentation_level(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $property = Property::query()->create([
            'user_id' => $user->id,
            'address' => '3 Test Street',
        ]);

        $evidence = Evidence::query()->create([
            'user_id' => $user->id,
            'source' => 'Listing portal',
            'source_type' => SourceType::Listing,
            'entity_type' => 'property',
            'entity_id' => $property->id,
            'confidence' => 0.8,
        ]);

        $response = $this->postJson('/api/v1/knowledge/facts', [
            'entity_type' => 'property',
            'entity_id' => $property->id,
            'fact_key' => 'listing_price',
            'fact_value' => ['amount' => 1_200_000],
            'evidence_ids' => [$evidence->id],
            'confidence' => 0.85,
        ]);

        // Unverified applies a 0.7 multiplier to the raw 0.85 → 0.595 → "uncertain".
        $response->assertCreated()
            ->assertJsonPath('data.presentation_level', 'uncertain');

        $this->assertDatabaseHas('knowledge_facts', [
            'entity_type' => 'property',
            'entity_id' => $property->id,
            'fact_key' => 'listing_price',
            'presentation_level' => 'uncertain',
        ]);
    }
}
