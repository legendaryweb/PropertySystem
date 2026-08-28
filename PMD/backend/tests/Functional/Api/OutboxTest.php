<?php

namespace Tests\Functional\Api;

use App\Models\Expense;
use App\Models\OutboxEvent;
use App\Models\Property;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\FunctionalTestCase;

class OutboxTest extends FunctionalTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function confirming_an_expense_writes_an_outbox_event_with_a_checksum(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);

        $this->postJson('/api/v1/expenses', [
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'category' => 'levy',
            'amount_cents' => 185_000,
            'occurred_on' => '2026-01-07',
            'relates_to_on' => '2026-01-01',
        ])->assertCreated();

        $expense = Expense::query()->firstOrFail();
        $this->assertNotNull($expense->checksum);
        $this->assertStringStartsWith('sha256:', $expense->checksum);

        $this->getJson('/api/v1/changes?since=0')
            ->assertOk()
            ->assertJsonPath('data.0.entity', 'expense')
            ->assertJsonPath('data.0.entity_id', $expense->id)
            ->assertJsonPath('data.0.checksum', $expense->checksum)
            ->assertJsonPath('meta.has_more', false);

        $this->assertSame(1, OutboxEvent::query()->count());
    }

    #[Test]
    public function a_corrected_amount_changes_the_checksum(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);

        $first = $this->postJson('/api/v1/expenses', [
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'category' => 'levy',
            'amount_cents' => 185_000,
            'occurred_on' => '2026-01-07',
        ])->assertCreated();

        $checksum = Expense::query()->findOrFail($first->json('data.id'))->checksum;

        $this->postJson('/api/v1/expenses', [
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'category' => 'levy',
            'amount_cents' => 200_000,
            'occurred_on' => '2026-01-07',
        ])->assertCreated();

        $second = Expense::query()->where('amount_cents', 200_000)->firstOrFail();
        $this->assertNotSame($checksum, $second->checksum);
        $this->assertSame(2, OutboxEvent::query()->count());
    }
}
