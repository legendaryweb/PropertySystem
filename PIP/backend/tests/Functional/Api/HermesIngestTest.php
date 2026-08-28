<?php

namespace Tests\Functional\Api;

use App\Domain\Knowledge\ServiceIngestPolicy;
use App\Domain\Knowledge\VerificationStatus;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

/**
 * Roadmap 4.3 / D §11.1: Hermes ingest is evidence + unverified fact, never a
 * property field write and never a verified fact.
 */
class HermesIngestTest extends FunctionalTestCase
{
    /**
     * @param  list<string>  $abilities
     */
    private function hermesToken(array $abilities = ['pip:read', 'pip:ingest']): string
    {
        $user = User::factory()->create([
            'email' => ServiceIngestPolicy::HERMES_EMAIL,
            'is_admin' => false,
            'is_active' => false,
        ]);

        return $user->createToken('hermes', $abilities)->plainTextToken;
    }

    #[Test]
    public function hermes_listing_is_evidence_backed_and_does_not_write_listing_price(): void
    {
        Queue::fake();

        $response = $this->withToken($this->hermesToken())
            ->postJson('/api/v1/ingest', [
                'type' => 'property_listing',
                'address' => '12 Hermes Crescent',
                'listing_price' => 1_100_000,
                'external_source' => 'hermes',
                'external_id' => 'h-1',
            ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'property_listing')
            ->assertJsonPath('data.verification_status', VerificationStatus::Unverified->value);

        $propertyId = $response->json('data.property_id');

        $this->assertDatabaseHas('properties', [
            'id' => $propertyId,
            'address' => '12 Hermes Crescent',
            'listing_price' => null,
        ]);

        $this->assertDatabaseHas('evidence', [
            'entity_type' => 'property',
            'entity_id' => $propertyId,
            'source_type' => 'hermes',
        ]);

        $this->assertDatabaseHas('knowledge_facts', [
            'entity_type' => 'property',
            'entity_id' => $propertyId,
            'fact_key' => 'listing_price',
            'verification_status' => VerificationStatus::Unverified->value,
        ]);

        $this->assertDatabaseCount('listing_price_points', 0);
        $this->assertNull(Property::query()->find($propertyId)?->listing_price);
    }

    #[Test]
    public function hermes_document_is_stamped_hermes_and_unverified(): void
    {
        Storage::fake('local');
        Queue::fake();

        $this->withToken($this->hermesToken())
            ->post('/api/v1/ingest', [
                'type' => 'pdf',
                'document_type' => 'other',
                'file' => UploadedFile::fake()->create('brief.pdf', 128, 'application/pdf'),
            ])
            ->assertCreated()
            ->assertJsonPath('data.verification_status', VerificationStatus::Unverified->value);

        $this->assertDatabaseHas('evidence', [
            'source_type' => 'hermes',
            'entity_type' => 'document',
        ]);

        $this->assertDatabaseHas('knowledge_facts', [
            'fact_key' => 'document',
            'verification_status' => VerificationStatus::Unverified->value,
        ]);
    }
}
