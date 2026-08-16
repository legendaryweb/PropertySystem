<?php

namespace Tests\Feature;

use App\Domain\Deal\DealStage;
use App\Domain\Reference\Checksum;
use App\Models\Deal;
use App\Models\Property;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Phase 3.3 — reference envelope + checksums (deliverable E §4).
 *
 * The acceptance criterion (a referenced amount changing is detectable) is
 * proved with the PIP entity that owns money today: a changed `listing_price`
 * moves the checksum, a cosmetic edit does not. The same proof holds for the
 * PMD expense amount TAX will reference once PMD exists.
 */
class ReferenceEnvelopeTest extends TestCase
{
    use RefreshDatabase;

    private function makeProperty(array $overrides = []): Property
    {
        $user = User::factory()->create();

        return Property::query()->create(array_merge([
            'user_id' => $user->id,
            'address' => '1 Checksum Road',
            'listing_price' => 1_000_000,
            'description' => 'Original marketing copy',
        ], $overrides))->fresh();
    }

    #[Test]
    public function a_material_change_moves_the_checksum(): void
    {
        $property = $this->makeProperty();

        $before = $property->referenceChecksum();

        $property->listing_price = 1_200_000; // material — the amount changed
        $property->save();

        $this->assertNotSame($before, $property->fresh()->referenceChecksum());
    }

    #[Test]
    public function a_cosmetic_change_keeps_the_checksum_stable(): void
    {
        $property = $this->makeProperty();

        $before = $property->referenceChecksum();

        $property->description = 'Reworded, but the facts are identical'; // cosmetic
        $property->save();

        $this->assertSame($before, $property->fresh()->referenceChecksum());
    }

    #[Test]
    public function the_checksum_is_order_independent(): void
    {
        $this->assertSame(
            Checksum::for(['amount' => '2500.00', 'currency' => 'ZAR', 'category' => 'repairs']),
            Checksum::for(['category' => 'repairs', 'currency' => 'ZAR', 'amount' => '2500.00']),
        );
    }

    #[Test]
    public function an_envelope_has_the_canonical_shape(): void
    {
        $property = $this->makeProperty();
        $asOf = new DateTimeImmutable('2026-08-15T10:00:00Z');

        $envelope = $property->referenceEnvelope($asOf, ['amount' => '1000000.00', 'currency' => 'ZAR'])->toArray();

        $this->assertSame(
            ['system', 'entity', 'id', 'uid', 'property_uid', 'as_of', 'checksum', 'display'],
            array_keys($envelope),
        );
        $this->assertSame('pip', $envelope['system']);
        $this->assertSame('property', $envelope['entity']);
        $this->assertSame($property->id, $envelope['id']);
        $this->assertSame($property->property_uid, $envelope['uid']);
        $this->assertSame($property->property_uid, $envelope['property_uid']);
        $this->assertSame('2026-08-15T10:00:00Z', $envelope['as_of']);
        $this->assertStringStartsWith('sha256:', $envelope['checksum']);
        $this->assertSame(['amount' => '1000000.00', 'currency' => 'ZAR'], $envelope['display']);
    }

    #[Test]
    public function a_stored_envelope_detects_a_later_material_change(): void
    {
        $property = $this->makeProperty();
        $stored = $property->referenceEnvelope(new DateTimeImmutable('2026-08-15T09:00:00Z'));

        $property->listing_price = 1_250_000;
        $property->save();

        $fresh = $property->fresh()->referenceEnvelope(new DateTimeImmutable('2026-08-16T09:00:00Z'));

        $this->assertTrue($fresh->changed($stored));
    }

    #[Test]
    public function a_stored_envelope_does_not_flag_a_cosmetic_change(): void
    {
        $property = $this->makeProperty();
        $stored = $property->referenceEnvelope(new DateTimeImmutable('2026-08-15T09:00:00Z'));

        $property->description = 'Cosmetic';
        $property->save();

        $fresh = $property->fresh()->referenceEnvelope(new DateTimeImmutable('2026-08-16T09:00:00Z'));

        $this->assertFalse($fresh->changed($stored));
    }

    #[Test]
    public function the_property_resource_exposes_the_checksum(): void
    {
        $user = User::factory()->create();
        $property = $this->makeProperty(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $this->getJson("/api/v1/properties/{$property->id}")
            ->assertOk()
            ->assertJsonPath('data.checksum', $property->referenceChecksum());
    }

    #[Test]
    public function a_deal_score_change_moves_the_checksum_but_an_internal_flag_does_not(): void
    {
        $user = User::factory()->create();
        $property = $this->makeProperty(['user_id' => $user->id]);

        $deal = Deal::query()->create([
            'user_id' => $user->id,
            'property_id' => $property->id,
            'stage' => DealStage::Scored,
            'investment_score' => 70,
            'risk_score' => 30,
            'composite_rank' => 65,
        ])->fresh();

        $before = $deal->referenceChecksum();

        $deal->investment_score = 88; // material — the score changed
        $deal->save();
        $afterScore = $deal->fresh()->referenceChecksum();
        $this->assertNotSame($before, $afterScore);

        $deal->notified = true; // internal flag — not part of the reference
        $deal->save();
        $this->assertSame($afterScore, $deal->fresh()->referenceChecksum());
    }

    #[Test]
    public function a_deal_envelope_anchors_to_the_property_uid(): void
    {
        $user = User::factory()->create();
        $property = $this->makeProperty(['user_id' => $user->id]);

        $deal = Deal::query()->create([
            'user_id' => $user->id,
            'property_id' => $property->id,
            'stage' => DealStage::Scored,
            'investment_score' => 70,
            'risk_score' => 30,
            'composite_rank' => 65,
        ]);

        $envelope = $deal->referenceEnvelope(new DateTimeImmutable('2026-08-15T10:00:00Z'))->toArray();

        $this->assertSame('deal', $envelope['entity']);
        $this->assertNull($envelope['uid']);
        $this->assertSame($property->property_uid, $envelope['property_uid']);
    }
}
