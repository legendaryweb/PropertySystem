<?php

namespace Tests\Functional\Api;

use App\Models\TaxDocument;
use App\Models\TaxEntity;
use App\Models\TaxLineItem;
use App\Models\TaxProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use PropertySystem\Ocr\CommandRunner;
use PropertySystem\Ocr\DocumentOcr;
use PropertySystem\Ocr\OcrProvider;
use Tests\Support\FunctionalTestCase;
use Tests\Support\Ocr\FixedTextOcrProvider;

final class TaxDocumentTest extends FunctionalTestCase
{
    #[Test]
    public function uploading_a_clicks_slip_identifies_medical_and_lists_gaps(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $profile = $this->profileFor($user);

        $upload = $this->post('/api/v1/tax-documents', [
            'tax_profile_id' => $profile->id,
            'file' => UploadedFile::fake()->create('Clicks-Centurion.pdf', 20, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertSame('medical', $upload->json('data.kind'));
        $this->assertSame('Clicks', $upload->json('data.supplier'));
        $this->assertSame('needs_review', $upload->json('data.review_status'));
        $this->assertContains('missing_date', $upload->json('data.gaps'));
        $this->assertContains('missing_items', $upload->json('data.gaps'));
        Storage::disk('local')->assertExists($this->documentPath($upload->json('data.id')));
    }

    #[Test]
    public function a_human_can_fill_gaps_and_confirm_claimable_items_as_money_facts(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $profile = $this->profileFor($user);

        $id = $this->post('/api/v1/tax-documents', [
            'tax_profile_id' => $profile->id,
            'file' => UploadedFile::fake()->create('Clicks-receipt.pdf', 20, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

        $this->patchJson("/api/v1/tax-documents/{$id}", [
            'kind' => 'medical',
            'supplier' => 'Clicks',
            'occurred_on' => '2026-08-12',
            'items' => [
                [
                    'description' => 'Panado',
                    'line_total_cents' => 4599,
                    'treatment' => 'qualifying_medical',
                    'taxable' => true,
                    'tax_line_code' => 'MEDICAL_QUALIFYING_EXPENSE',
                ],
                [
                    'description' => 'Still water',
                    'line_total_cents' => 1800,
                    'treatment' => 'not_claimable',
                    'taxable' => false,
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('data.calculated_total_cents', 6399)
            ->assertJsonPath('data.gaps', []);

        $this->postJson("/api/v1/tax-documents/{$id}/confirm")
            ->assertOk()
            ->assertJsonPath('data.review_status', 'confirmed');

        $line = TaxLineItem::query()->where('tax_document_id', $id)->sole();
        $this->assertSame('MEDICAL_QUALIFYING_EXPENSE', $line->code);
        $this->assertSame(4599, $line->amount_cents);
        $this->assertSame('confirmed', $line->status->value);
        $this->assertSame('slip_review', $line->provenance->value);
        $this->assertSame('2026-08-12', $line->occurred_on->toDateString());
        $this->assertSame(1, TaxLineItem::query()->where('tax_document_id', $id)->count());
    }

    #[Test]
    public function confirm_is_blocked_until_the_date_and_items_are_filled(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $profile = $this->profileFor($user);

        $id = $this->post('/api/v1/tax-documents', [
            'tax_profile_id' => $profile->id,
            'file' => UploadedFile::fake()->create('Clicks-receipt.pdf', 20, 'application/pdf'),
        ], ['Accept' => 'application/json'])->json('data.id');

        $this->postJson("/api/v1/tax-documents/{$id}/confirm")->assertStatus(422);
    }

    #[Test]
    public function a_chamberlains_filename_is_a_property_slip(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $profile = $this->profileFor($user);

        $this->post('/api/v1/tax-documents', [
            'tax_profile_id' => $profile->id,
            'file' => UploadedFile::fake()->create('Chamberlains-Centurion.pdf', 20, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.kind', 'property')
            ->assertJsonPath('data.supplier', 'Chamberlains');
    }

    #[Test]
    public function ocr_text_identifies_a_clicks_till_when_the_filename_does_not(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $profile = $this->profileFor($user);
        $till = "Clicks\n12/08/2026\nPanado 45.99\nStill water 18.00\nTOTAL 63.99";
        $ocr = new FixedTextOcrProvider($till);
        $this->app->instance(OcrProvider::class, $ocr);
        $this->app->instance(DocumentOcr::class, new DocumentOcr(
            $ocr,
            $this->app->make(CommandRunner::class),
            enableImageOcr: true,
            enablePdfRaster: false,
        ));

        $upload = $this->post('/api/v1/tax-documents', [
            'tax_profile_id' => $profile->id,
            'file' => UploadedFile::fake()->create('till-photo.jpg', 20, 'image/jpeg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertSame($till, $upload->json('data.ocr_text'));
        $this->assertSame('medical', $upload->json('data.kind'));
        $this->assertSame('Clicks', $upload->json('data.supplier'));
        $this->assertSame('2026-08-12', $upload->json('data.occurred_on'));
        $this->assertSame(4599, $upload->json('data.items.0.line_total_cents'));
        $this->assertSame(1800, $upload->json('data.items.1.line_total_cents'));
        $this->assertSame(6399, $upload->json('data.printed_total_cents'));
        $this->assertSame(6399, $upload->json('data.calculated_total_cents'));
    }

    #[Test]
    public function a_stranger_cannot_see_another_users_slip(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $profile = $this->profileFor($owner);
        $document = TaxDocument::factory()->create(['tax_profile_id' => $profile->id]);

        Sanctum::actingAs($stranger);
        $this->getJson("/api/v1/tax-documents/{$document->id}")->assertNotFound();
        $this->getJson('/api/v1/tax-documents')->assertOk()->assertJsonCount(0, 'data');
    }

    #[Test]
    public function a_platform_admin_without_a_grant_cannot_see_slips(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $profile = $this->profileFor($owner);
        $document = TaxDocument::factory()->create(['tax_profile_id' => $profile->id]);

        Sanctum::actingAs($admin);
        $this->getJson("/api/v1/tax-documents/{$document->id}")->assertNotFound();
    }

    private function profileFor(User $owner): TaxProfile
    {
        $entity = TaxEntity::factory()->create(['created_by' => $owner->id, 'type' => 'personal']);
        $profile = TaxProfile::factory()->create(['tax_entity_id' => $entity->id]);
        $profile->grants()->create(['user_id' => $owner->id, 'grant_level' => 'owner']);

        return $profile;
    }

    private function documentPath(string $id): string
    {
        $document = TaxDocument::query()->findOrFail($id);

        return $document->storage_path;
    }
}
