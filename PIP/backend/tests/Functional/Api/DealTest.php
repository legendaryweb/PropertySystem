<?php

namespace Tests\Functional\Api;

use App\Domain\Deal\DealStage;
use App\Models\Deal;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

class DealTest extends FunctionalTestCase
{
    /**
     * @return array{0: User, 1: Property, 2: Deal}
     */
    private function makeDeal(): array
    {
        $user = User::factory()->create();
        $property = Property::query()->create([
            'user_id' => $user->id,
            'address' => '1 Deal Drive',
            'listing_price' => 1_000_000,
        ]);
        $deal = Deal::query()->create([
            'user_id' => $user->id,
            'property_id' => $property->id,
            'stage' => DealStage::Discovered,
        ]);

        return [$user, $property, $deal];
    }

    #[Test]
    public function deals_index_lists_deals(): void
    {
        [$user, , $deal] = $this->makeDeal();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/deals')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $deal->id)
            ->assertJsonPath('data.0.stage', 'discovered');
    }

    #[Test]
    public function deal_show_returns_deal_with_property(): void
    {
        [$user, $property, $deal] = $this->makeDeal();
        Sanctum::actingAs($user);

        $this->getJson("/api/v1/deals/{$deal->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $deal->id)
            ->assertJsonPath('data.property.id', $property->id);
    }

    #[Test]
    public function deal_can_be_dismissed(): void
    {
        [$user, , $deal] = $this->makeDeal();
        Sanctum::actingAs($user);

        $this->patchJson("/api/v1/deals/{$deal->id}/dismiss")
            ->assertOk()
            ->assertJsonPath('data.stage', 'dismissed');

        $this->assertDatabaseHas('deals', [
            'id' => $deal->id,
            'stage' => 'dismissed',
        ]);
        $this->assertNotNull($deal->fresh()->dismissed_at);
    }

    #[Test]
    public function deal_can_be_rescored(): void
    {
        Notification::fake();
        config()->set('deal.notify_enabled', false);
        // Permissive thresholds make the rescore deterministic: it always lands on "notified".
        config()->set('deal.thresholds.investment_score', -1e9);
        config()->set('deal.thresholds.max_risk_score', 1e9);
        config()->set('deal.thresholds.composite_rank', -1e9);

        [$user, , $deal] = $this->makeDeal();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/deals/{$deal->id}/rescore")
            ->assertOk()
            ->assertJsonPath('data.id', $deal->id)
            ->assertJsonPath('data.stage', 'notified');

        $this->assertNotNull($deal->fresh()->composite_rank);
        $assumptions = $deal->fresh()->metadata['score_assumptions'] ?? null;
        $this->assertIsArray($assumptions);
        $this->assertEquals(10.5, $assumptions['bond_rate_percent']);
        $this->assertSame(20, $assumptions['bond_term_years']);
        $this->assertEquals(90, $assumptions['ltv_percent']);
        $this->assertIsNumeric($assumptions['monthly_instalment']);
    }
}
