<?php

namespace Tests\Functional\Api;

use App\Models\Property;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

/**
 * Phase 3.4 — `GET /api/v1/changes` outbox polling (deliverable D §10.2).
 *
 * A material PIP change appears on the feed with its reference checksum, the
 * cursor is an opaque event id that is ordered, replay-safe and idempotent, and
 * machine clients are gated by `pip:read` while session humans are not.
 */
class ChangeNotificationTest extends FunctionalTestCase
{
    /**
     * @param  list<string>  $abilities
     */
    private function bearer(User $user, array $abilities): string
    {
        return $user->createToken('test', $abilities)->plainTextToken;
    }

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
    public function a_material_change_appears_on_the_feed_with_the_correct_checksum(): void
    {
        $user = User::factory()->create();
        $property = $this->makeProperty(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $first = $this->getJson('/api/v1/changes')->assertOk();
        $cursor = $first->json('meta.cursor');

        $this->assertSame('property', $first->json('data.0.entity'));
        $this->assertSame('created', $first->json('data.0.change'));
        $this->assertSame($property->referenceChecksum(), $first->json('data.0.checksum'));

        $property->listing_price = 1_250_000; // material change
        $property->save();

        $second = $this->getJson('/api/v1/changes?since='.$cursor)->assertOk();

        $this->assertSame('property', $second->json('data.0.entity'));
        $this->assertSame('updated', $second->json('data.0.change'));
        $this->assertSame($property->fresh()->referenceChecksum(), $second->json('data.0.checksum'));
    }

    #[Test]
    public function the_endpoint_returns_the_contract_shape(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->makeProperty();

        $response = $this->getJson('/api/v1/changes')->assertOk();

        $response->assertJsonStructure([
            'data' => [[
                'id',
                'entity',
                'entity_id',
                'entity_uid',
                'change',
                'checksum',
                'occurred_at',
            ]],
            'meta' => ['cursor', 'has_more'],
        ]);

        $this->assertFalse($response->json('meta.has_more'));
        $this->assertSame(
            (string) $response->json('data.0.id'),
            $response->json('meta.cursor'),
        );
    }

    #[Test]
    public function cursor_polling_is_ordered_and_replay_safe(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->makeProperty(['user_id' => $user->id, 'address' => '1 First Road']);
        $this->makeProperty(['user_id' => $user->id, 'address' => '2 Second Road']);
        $this->makeProperty(['user_id' => $user->id, 'address' => '3 Third Road']);

        $page1 = $this->getJson('/api/v1/changes?limit=2')->assertOk();

        $this->assertCount(2, $page1->json('data'));
        $this->assertTrue($page1->json('meta.has_more'));

        $firstId = $page1->json('data.0.id');
        $secondId = $page1->json('data.1.id');
        $this->assertLessThan($secondId, $firstId); // ascending by event id
        $cursor = $page1->json('meta.cursor');

        $page2 = $this->getJson('/api/v1/changes?since='.$cursor.'&limit=2')->assertOk();

        $this->assertCount(1, $page2->json('data'));
        $this->assertFalse($page2->json('meta.has_more'));

        // Replaying from the beginning returns the same events (idempotent).
        $replay = $this->getJson('/api/v1/changes?limit=2')->assertOk();
        $this->assertSame($firstId, $replay->json('data.0.id'));
        $this->assertSame($secondId, $replay->json('data.1.id'));
    }

    #[Test]
    public function a_pip_read_token_can_poll_changes(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['pip:read']))
            ->getJson('/api/v1/changes')
            ->assertOk();
    }

    #[Test]
    public function a_token_without_pip_read_cannot_poll_changes(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['pip:ingest']))
            ->getJson('/api/v1/changes')
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden');
    }

    #[Test]
    public function a_session_human_polls_changes_without_an_ability(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/changes')->assertOk();
    }

    #[Test]
    public function an_unauthenticated_request_is_rejected(): void
    {
        $this->getJson('/api/v1/changes')->assertUnauthorized();
    }
}
