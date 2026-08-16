<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class IngestTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function manual_note_ingest_creates_evidence_and_observation(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $property = Property::query()->create([
            'user_id' => $user->id,
            'address' => '1 Note Street',
        ]);

        $this->postJson('/api/v1/ingest', [
            'type' => 'manual_note',
            'entity_type' => 'property',
            'entity_id' => $property->id,
            'content' => 'Agent says the roof was replaced in 2024.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'manual_note')
            ->assertJsonPath('data.entity_type', 'property');

        $this->assertDatabaseHas('evidence', [
            'entity_type' => 'property',
            'entity_id' => $property->id,
            'source_type' => 'manual',
        ]);

        $this->assertDatabaseHas('observations', [
            'entity_type' => 'property',
            'entity_id' => $property->id,
            'content' => 'Agent says the roof was replaced in 2024.',
        ]);
    }

    #[Test]
    public function property_listing_ingest_creates_property_and_price_point(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/ingest', [
            'type' => 'property_listing',
            'address' => '2 Listing Lane',
            'listing_price' => 1_250_000,
            'external_source' => 'portal',
            'external_id' => 'ext-42',
        ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'property_listing')
            ->assertJsonPath('data.deduplicated', false);

        $this->assertDatabaseHas('properties', [
            'address' => '2 Listing Lane',
            'external_source' => 'portal',
            'external_id' => 'ext-42',
        ]);

        $this->assertDatabaseCount('listing_price_points', 1);
    }

    #[Test]
    public function property_listing_ingest_deduplicates_on_external_id(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $payload = [
            'type' => 'property_listing',
            'address' => '3 Dedupe Drive',
            'listing_price' => 900_000,
            'external_source' => 'portal',
            'external_id' => 'ext-7',
        ];

        $first = $this->postJson('/api/v1/ingest', $payload)->assertCreated();
        $propertyId = $first->json('data.property_id');

        $second = $this->postJson('/api/v1/ingest', [...$payload, 'listing_price' => 950_000])
            ->assertCreated()
            ->assertJsonPath('data.property_id', $propertyId)
            ->assertJsonPath('data.deduplicated', true);

        $this->assertDatabaseCount('properties', 1);
        $this->assertSame(950_000.0, (float) Property::find($propertyId)->listing_price);
    }

    #[Test]
    public function pdf_ingest_creates_document_and_evidence(): void
    {
        Storage::fake('local');
        Queue::fake();

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->post('/api/v1/ingest', [
            'type' => 'pdf',
            'document_type' => 'financial_statement',
            'file' => UploadedFile::fake()->create('statement.pdf', 512, 'application/pdf'),
        ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'pdf');

        $this->assertDatabaseHas('documents', [
            'original_filename' => 'statement.pdf',
            'document_type' => 'financial_statement',
        ]);

        $this->assertDatabaseHas('evidence', [
            'source_type' => 'document',
            'entity_type' => 'document',
        ]);
    }

    #[Test]
    public function unsupported_ingest_type_is_rejected(): void
    {
        Queue::fake();

        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/ingest', ['type' => 'bogus'])
            ->assertStatus(422);
    }
}
