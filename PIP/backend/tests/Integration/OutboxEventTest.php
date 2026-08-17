<?php

namespace Tests\Integration;

use App\Domain\Deal\DealStage;
use App\Models\Deal;
use App\Models\OutboxEvent;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Support\IntegrationTestCase;

/**
 * Phase 3.4 — the outbox is written in the same transaction as the domain
 * change, only on material changes, and carries the entity's reference checksum
 * (deliverable D §10.1, E §4.1).
 */
class OutboxEventTest extends IntegrationTestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeProperty(array $overrides = []): Property
    {
        if (! array_key_exists('user_id', $overrides)) {
            $overrides['user_id'] = User::factory()->create()->id;
        }

        return Property::query()->create(array_merge([
            'address' => '1 Outbox Road',
            'listing_price' => 1_000_000,
        ], $overrides));
    }

    #[Test]
    public function creating_a_property_records_a_created_event_with_the_matching_checksum(): void
    {
        $property = $this->makeProperty();

        $event = OutboxEvent::query()
            ->where('entity', 'property')
            ->where('entity_id', $property->id)
            ->first();

        $this->assertNotNull($event);
        $this->assertSame('created', $event->change);
        $this->assertSame($property->referenceChecksum(), $event->checksum);
        $this->assertSame($property->property_uid, $event->entity_uid);
    }

    #[Test]
    public function a_material_update_records_an_updated_event_with_the_new_checksum(): void
    {
        $property = $this->makeProperty();
        $before = $property->referenceChecksum();

        $property->listing_price = 1_200_000; // material — the money changed
        $property->save();

        $event = OutboxEvent::query()
            ->where('entity', 'property')
            ->where('entity_id', $property->id)
            ->where('change', 'updated')
            ->first();

        $this->assertNotNull($event);
        $this->assertNotSame($before, $event->checksum);
        $this->assertSame($property->fresh()->referenceChecksum(), $event->checksum);
    }

    #[Test]
    public function a_cosmetic_update_records_no_event(): void
    {
        $property = $this->makeProperty();
        $countBefore = OutboxEvent::query()->count();

        $property->description = 'Reworded marketing copy'; // cosmetic — not material
        $property->save();

        $this->assertSame($countBefore, OutboxEvent::query()->count());
    }

    #[Test]
    public function deleting_a_property_records_a_deleted_event_with_a_null_checksum(): void
    {
        $property = $this->makeProperty();

        $property->delete();

        $event = OutboxEvent::query()
            ->where('entity', 'property')
            ->where('entity_id', $property->id)
            ->where('change', 'deleted')
            ->first();

        $this->assertNotNull($event);
        $this->assertNull($event->checksum);
    }

    #[Test]
    public function a_deal_score_change_records_an_updated_event_but_an_internal_flag_does_not(): void
    {
        $property = $this->makeProperty();
        $user = $property->user;

        $deal = Deal::query()->create([
            'user_id' => $user->id,
            'property_id' => $property->id,
            'stage' => DealStage::Scored,
            'investment_score' => 70,
            'risk_score' => 30,
            'composite_rank' => 65,
        ]);

        $before = $deal->referenceChecksum();

        $deal->investment_score = 88; // material — the score changed
        $deal->save();

        $event = OutboxEvent::query()
            ->where('entity', 'deal')
            ->where('entity_id', $deal->id)
            ->where('change', 'updated')
            ->latest('id')
            ->first();

        $this->assertNotNull($event);
        $this->assertNotSame($before, $event->checksum);
        $this->assertSame($deal->fresh()->referenceChecksum(), $event->checksum);

        $countBefore = OutboxEvent::query()->where('entity', 'deal')->where('entity_id', $deal->id)->count();

        $deal->notified = true; // internal flag — not material
        $deal->save();

        $this->assertSame(
            $countBefore,
            OutboxEvent::query()->where('entity', 'deal')->where('entity_id', $deal->id)->count(),
        );
    }

    #[Test]
    public function a_rolled_back_domain_change_discards_its_outbox_row(): void
    {
        try {
            DB::transaction(function (): void {
                $this->makeProperty(['address' => '2 Rolled Back Road']);

                throw new RuntimeException('simulated failure');
            });

            $this->fail('Expected the transaction to roll back.');
        } catch (RuntimeException) {
            // expected — the savepoint rolls back both writes together.
        }

        $this->assertSame(0, Property::query()->where('address', '2 Rolled Back Road')->count());
        $this->assertSame(0, OutboxEvent::query()->count());
    }
}
