<?php

namespace Tests\Integration;

use App\Models\Expense;
use App\Models\Property;
use App\Services\TaxPublisher;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\IntegrationTestCase;

final class TaxPublisherTest extends IntegrationTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function a_confirmed_expense_is_pushed_with_category_not_a_tax_code(): void
    {
        Http::fake([
            'http://tax.test/api/v1/ingest' => Http::response(['data' => ['id' => 'line-1']], 201),
        ]);
        config([
            'services.tax.base_url' => 'http://tax.test',
            'services.tax.ingest_token' => 'tax-token',
        ]);

        $world = $this->ownerWithEntity();
        $world['entity']->update(['tax_profile_id' => 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $expense = Expense::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'category' => 'levy',
            'amount_cents' => 185_000,
            'occurred_on' => '2026-01-07',
        ]);

        app(TaxPublisher::class)->expense($expense, $property, $world['entity']->fresh());

        Http::assertSent(function ($request) {
            $payload = $request->data();

            return $request->url() === 'http://tax.test/api/v1/ingest'
                && $payload['system'] === 'pmd'
                && $payload['entity'] === 'expense'
                && $payload['category'] === 'levy'
                && ! isset($payload['code'])
                && $payload['amount_cents'] === 185_000
                && strlen((string) $payload['checksum']) === 64;
        });
    }

    #[Test]
    public function no_push_occurs_when_the_entity_has_no_tax_profile(): void
    {
        Http::fake();
        $world = $this->ownerWithEntity();
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $expense = Expense::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
        ]);

        app(TaxPublisher::class)->expense($expense, $property, $world['entity']);

        Http::assertNothingSent();
        $this->assertDatabaseHas('outbox_events', ['entity' => 'expense', 'entity_id' => $expense->id]);
    }
}
