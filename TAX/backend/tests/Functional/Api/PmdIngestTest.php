<?php

namespace Tests\Functional\Api;

use App\Models\TaxEntity;
use App\Models\TaxLineItem;
use App\Models\TaxProfile;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

final class PmdIngestTest extends FunctionalTestCase
{
    #[Test]
    public function a_pmd_token_creates_a_proposed_line_with_a_reference_envelope(): void
    {
        $user = User::factory()->create();
        $profile = $this->profileFor($user);
        $checksum = hash('sha256', 'rent-june');

        $this->withToken($user->createToken('pmd', ['tax:ingest'])->plainTextToken)
            ->postJson('/api/v1/ingest', $this->payload($profile->id, $checksum))
            ->assertCreated()
            ->assertJsonPath('data.code', 'RENTAL')
            ->assertJsonPath('data.status', 'proposed')
            ->assertJsonPath('data.provenance', 'pmd_reference')
            ->assertJsonPath('data.source_system', 'pmd')
            ->assertJsonPath('data.source_checksum', $checksum);
    }

    #[Test]
    public function the_same_envelope_is_idempotent(): void
    {
        $user = User::factory()->create();
        $profile = $this->profileFor($user);
        $checksum = hash('sha256', 'rent-june');
        $token = $user->createToken('pmd', ['tax:ingest'])->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/ingest', $this->payload($profile->id, $checksum))
            ->assertCreated();

        $this->withToken($token)
            ->postJson('/api/v1/ingest', $this->payload($profile->id, $checksum))
            ->assertOk()
            ->assertJsonPath('data.source_checksum', $checksum);

        $this->assertSame(1, TaxLineItem::query()->count());
    }

    #[Test]
    public function a_checksum_mismatch_flags_review_and_does_not_restate_the_amount(): void
    {
        $user = User::factory()->create();
        $profile = $this->profileFor($user);
        $token = $user->createToken('pmd', ['tax:ingest'])->plainTextToken;
        $first = hash('sha256', 'rent-june');
        $second = hash('sha256', 'rent-june-corrected');

        $this->withToken($token)
            ->postJson('/api/v1/ingest', $this->payload($profile->id, $first, 850_000))
            ->assertCreated();

        $this->withToken($token)
            ->postJson('/api/v1/ingest', $this->payload($profile->id, $second, 900_000))
            ->assertStatus(409)
            ->assertJsonPath('code', 'conflict');

        $item = TaxLineItem::query()->firstOrFail();
        $this->assertSame(850_000, $item->amount_cents);
        $this->assertSame('proposed', $item->status->value);
        $this->assertNotNull($item->review_reason);
    }

    #[Test]
    public function a_read_token_cannot_ingest(): void
    {
        $user = User::factory()->create();
        $profile = $this->profileFor($user);

        $this->withToken($user->createToken('ds', ['tax:read'])->plainTextToken)
            ->postJson('/api/v1/ingest', $this->payload($profile->id, hash('sha256', 'x')))
            ->assertForbidden();
    }

    #[Test]
    public function a_session_human_is_not_blocked_from_ingest(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $profile = $this->profileFor($user);

        $this->postJson('/api/v1/ingest', $this->payload($profile->id, hash('sha256', 'human')))
            ->assertCreated();
    }

    #[Test]
    public function a_pmd_category_is_mapped_to_a_line_code_without_pmd_sending_one(): void
    {
        $user = User::factory()->create();
        $profile = $this->profileFor($user);
        $checksum = hash('sha256', 'levy-jan');

        $this->withToken($user->createToken('pmd', ['tax:ingest'])->plainTextToken)
            ->postJson('/api/v1/ingest', [
                'system' => 'pmd',
                'entity' => 'expense',
                'id' => 'exp-1',
                'checksum' => $checksum,
                'tax_profile_id' => $profile->id,
                'category' => 'levy',
                'amount_cents' => 185_000,
                'occurred_on' => '2026-01-07',
                'property_label' => 'La Raigne',
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'RENTAL_LEVY')
            ->assertJsonPath('data.status', 'proposed')
            ->assertJsonPath('data.amount_cents', 185_000);
    }

    private function profileFor(User $owner): TaxProfile
    {
        $entity = TaxEntity::factory()->create(['created_by' => $owner->id]);
        $profile = TaxProfile::factory()->create(['tax_entity_id' => $entity->id]);
        $profile->grants()->create(['user_id' => $owner->id, 'grant_level' => 'owner']);

        return $profile;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $profileId, string $checksum, int $amount = 850_000): array
    {
        return [
            'system' => 'pmd',
            'entity' => 'property-1',
            'id' => 'txn-88',
            'checksum' => $checksum,
            'tax_profile_id' => $profileId,
            'code' => 'RENTAL',
            'amount_cents' => $amount,
            'occurred_on' => '2026-06-30',
            'property_label' => 'La Raigne',
        ];
    }
}
