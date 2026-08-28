<?php

namespace Tests\Functional\Api;

use App\Models\Assumption;
use App\Models\StrategyRule;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\FunctionalTestCase;

final class SettingsTest extends FunctionalTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function an_unknown_assumption_key_is_rejected(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);

        $this->postJson('/api/v1/assumptions', [
            'ownership_entity_id' => $world['entity']->id,
            'set_name' => 'Default',
            'key' => 'MADE_UP_RATE',
            'value' => 1200,
            'effective_from' => '2026-01-01',
        ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed');
    }

    #[Test]
    public function a_catalogue_assumption_appends_and_is_listed(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);

        $this->postJson('/api/v1/assumptions', [
            'ownership_entity_id' => $world['entity']->id,
            'set_name' => 'Default',
            'key' => 'AVAILABLE_CASH',
            'value' => 250_000_00,
            'effective_from' => '2026-01-01',
        ])->assertCreated();

        $this->assertSame(1, Assumption::query()->count());
        $this->getJson('/api/v1/assumptions?ownership_entity_id='.$world['entity']->id)
            ->assertOk()
            ->assertJsonPath('data.0.key', 'AVAILABLE_CASH')
            ->assertJsonPath('data.0.value', 250_000_00)
            ->assertJsonFragment(['AVAILABLE_CASH']);
    }

    #[Test]
    public function a_strategy_rule_appends_and_an_unknown_key_is_rejected(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);

        $this->postJson('/api/v1/strategy-rules', [
            'ownership_entity_id' => $world['entity']->id,
            'key' => 'NOT_A_RULE',
            'threshold' => 0,
            'effective_from' => '2026-01-01',
        ])->assertStatus(422);

        $this->postJson('/api/v1/strategy-rules', [
            'ownership_entity_id' => $world['entity']->id,
            'key' => 'MINIMUM_NET_CASH_FLOW',
            'threshold' => -50_000,
            'watch_band' => 10_000,
            'effective_from' => '2026-01-01',
        ])->assertCreated();

        $this->assertSame(1, StrategyRule::query()->count());
        $this->getJson('/api/v1/strategy-rules?ownership_entity_id='.$world['entity']->id)
            ->assertOk()
            ->assertJsonPath('data.0.key', 'MINIMUM_NET_CASH_FLOW')
            ->assertJsonPath('data.0.threshold', -50_000);
    }

    #[Test]
    public function copying_assumptions_writes_new_rows_on_the_destination_entity(): void
    {
        $personal = $this->ownerWithEntity('personal', 'Personal');
        $business = $this->ownerWithEntity('company', 'Business');
        $business['entity']->grants()->create([
            'user_id' => $personal['user']->id,
            'grant_level' => 'owner',
        ]);
        Sanctum::actingAs($personal['user']);

        $this->postJson('/api/v1/assumptions', [
            'ownership_entity_id' => $personal['entity']->id,
            'set_name' => 'Default',
            'key' => 'AVAILABLE_CASH',
            'value' => 40_000_000,
            'effective_from' => '2026-01-01',
        ])->assertCreated();

        $this->postJson('/api/v1/assumptions/copy', [
            'from_ownership_entity_id' => $personal['entity']->id,
            'ownership_entity_id' => $business['entity']->id,
            'effective_from' => '2026-03-01',
        ])
            ->assertCreated()
            ->assertJsonPath('copied', 1);

        $this->assertDatabaseHas('assumptions', [
            'ownership_entity_id' => $business['entity']->id,
            'key' => 'AVAILABLE_CASH',
            'value' => 40_000_000,
        ]);
        $this->assertSame(2, Assumption::query()->count());
    }
}
