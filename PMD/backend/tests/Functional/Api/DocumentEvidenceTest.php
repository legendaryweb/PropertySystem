<?php

namespace Tests\Functional\Api;

use App\Models\Property;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\FunctionalTestCase;

final class DocumentEvidenceTest extends FunctionalTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function a_document_stores_the_sha256_of_its_bytes_and_can_be_linked_as_evidence(): void
    {
        Storage::fake();
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $contents = "levy statement January 2026\n";
        $file = UploadedFile::fake()->createWithContent('levy-jan.pdf', $contents);

        $created = $this->post('/api/v1/documents', [
            'ownership_entity_id' => $world['entity']->id,
            'kind' => 'levy_statement',
            'file' => $file,
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertSame(hash('sha256', $contents), $created->json('data.checksum'));
        $this->assertSame('levy-jan.pdf', $created->json('data.original_filename'));

        $this->postJson('/api/v1/documents/'.$created->json('data.id').'/evidence', [
            'entity' => 'expense',
            'entity_id' => 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa',
            'role' => 'source',
        ])->assertCreated();

        $this->getJson('/api/v1/documents?ownership_entity_id='.$world['entity']->id)
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/timeline?ownership_entity_id='.$world['entity']->id)
            ->assertOk()
            ->assertJsonPath('data.0.entity', 'document');
    }

    #[Test]
    public function a_levy_statement_with_an_amount_proposes_an_expense_and_does_not_post_it(): void
    {
        Storage::fake();
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $contents = (string) PmdVectors::LEVY_STATEMENT_JANUARY_2026['text'];
        $file = UploadedFile::fake()->createWithContent('levy.txt', $contents);

        $created = $this->post('/api/v1/documents', [
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'kind' => 'levy_statement',
            'file' => $file,
        ], ['Accept' => 'application/json'])
            ->assertCreated();

        $this->assertNotNull($created->json('data.proposed_record_id'));
        $this->assertDatabaseCount('expenses', 0);
        $this->assertDatabaseHas('proposed_records', [
            'id' => $created->json('data.proposed_record_id'),
            'entity' => 'expense',
            'status' => 'proposed',
            'source' => 'ocr',
        ]);
        $this->assertSame(
            PmdVectors::LEVY_STATEMENT_JANUARY_2026['amount_cents'],
            $this->getJson('/api/v1/proposed-records?ownership_entity_id='.$world['entity']->id)
                ->json('data.0.payload.amount_cents'),
        );
    }

    #[Test]
    public function an_unknown_document_kind_is_rejected(): void
    {
        Storage::fake();
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $file = UploadedFile::fake()->createWithContent('x.txt', "Amount due: R1,850.00\nDate: 7 January 2026\n");

        $this->post('/api/v1/documents', [
            'ownership_entity_id' => $world['entity']->id,
            'kind' => 'tax_certificate',
            'file' => $file,
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed');
    }

    #[Test]
    public function an_expense_can_carry_the_supporting_document_id(): void
    {
        Storage::fake();
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $file = UploadedFile::fake()->createWithContent('levy-jan.pdf', "levy statement January 2026\n");
        $document = $this->post('/api/v1/documents', [
            'ownership_entity_id' => $world['entity']->id,
            'kind' => 'levy_statement',
            'file' => $file,
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->postJson('/api/v1/expenses', [
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'category' => 'levy',
            'amount_cents' => 185_000,
            'occurred_on' => '2026-01-07',
            'relates_to_on' => '2026-01-01',
            'document_id' => $document->json('data.id'),
        ])
            ->assertCreated()
            ->assertJsonPath('data.document_id', $document->json('data.id'))
            ->assertJsonPath('data.category', 'levy');
    }
}
