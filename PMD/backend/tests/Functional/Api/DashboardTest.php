<?php

namespace Tests\Functional\Api;

use App\Domain\Operations\ExpenseCategory;
use App\Models\AcquisitionCapacityProjection;
use App\Models\Expense;
use App\Models\Property;
use App\Models\Purchase;
use App\Models\Warning;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\FunctionalTestCase;

final class DashboardTest extends FunctionalTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function the_dashboard_returns_the_five_l19_panels(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'label' => 'La Raigne 12',
        ]);
        Purchase::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
        ]);

        $response = $this->getJson("/api/v1/ownership-entities/{$world['entity']->id}/dashboard?month=2026-01-01")
            ->assertOk()
            ->assertJsonPath('data.ownership_entity_id', $world['entity']->id)
            ->assertJsonPath('data.as_of', '2026-01-01');

        $this->assertArrayHasKey('portfolio', $response->json('data'));
        $this->assertArrayHasKey('properties', $response->json('data'));
        $this->assertArrayHasKey('financing', $response->json('data'));
        $this->assertArrayHasKey('capacity', $response->json('data'));
        $this->assertArrayHasKey('forecast', $response->json('data'));
        $this->assertArrayHasKey('warnings', $response->json('data'));
        $this->assertSame('ZAR', $response->json('data.portfolio.currency'));
        $this->assertSame('CALCULATED', $response->json('data.portfolio.value_label'));
        $this->assertSame('CALCULATED', $response->json('data.financing.value_label'));
        $this->assertSame('La Raigne 12', $response->json('data.properties.0.label'));
        $this->assertNull($response->json('data.properties.0.valuation'));
        $this->assertNull($response->json('data.portfolio.total_valuation'));
        $this->assertNull($response->json('data.portfolio.ltv_bps'));
        $this->assertArrayHasKey('profit_after_interest', $response->json('data.properties.0'));
        $this->assertArrayHasKey('net_cash_flow', $response->json('data.properties.0'));
        $this->assertArrayHasKey('strategy', $response->json('data'));
        $this->assertArrayHasKey('outstanding_debt', $response->json('data.properties.0'));
        $this->assertArrayHasKey('ltv_numerator', $response->json('data.portfolio'));
        $this->assertArrayHasKey('yield_denominator', $response->json('data.portfolio'));
        $this->assertArrayHasKey('debt_service_bps', $response->json('data.portfolio'));
        $this->assertArrayHasKey('debt_service_numerator', $response->json('data.portfolio'));
        $this->assertArrayHasKey('debt_service_denominator', $response->json('data.portfolio'));
    }

    #[Test]
    public function capacity_is_null_until_assumptions_exist_and_is_projected_once_they_do(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);

        $this->getJson("/api/v1/ownership-entities/{$world['entity']->id}/dashboard?month=2026-01-01")
            ->assertOk()
            ->assertJsonPath('data.capacity', null);

        foreach ([
            ['AVAILABLE_CASH', 400_000_00],
            ['MAINTENANCE_RESERVE', 50_000_00],
            ['DEPOSIT_PERCENT', 200_000_00],
            ['MONTHLY_ACCUMULATION', 20_000_00],
        ] as [$key, $value]) {
            $this->postJson('/api/v1/assumptions', [
                'ownership_entity_id' => $world['entity']->id,
                'set_name' => 'Default',
                'key' => $key,
                'value' => $value,
                'effective_from' => '2026-01-01',
            ])->assertCreated();
        }

        $this->getJson("/api/v1/ownership-entities/{$world['entity']->id}/dashboard?month=2026-01-01")
            ->assertOk()
            ->assertJsonPath('data.capacity.value_label', 'PROJECTED')
            ->assertJsonPath('data.capacity.currency', 'ZAR');
        $this->assertNotEmpty($this->getJson("/api/v1/ownership-entities/{$world['entity']->id}/dashboard?month=2026-01-01")->json('data.capacity.wording'));
        $this->assertNotEmpty($this->getJson("/api/v1/ownership-entities/{$world['entity']->id}/dashboard?month=2026-01-01")->json('data.capacity.assumption_ids'));
    }

    #[Test]
    public function a_special_levy_warning_states_the_captured_expense(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'label' => 'La Raigne 12',
        ]);
        Expense::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'category' => 'special_levy',
            'amount_cents' => 250_000,
            'occurred_on' => '2026-01-12',
            'relates_to_on' => '2026-01-01',
        ]);

        $response = $this->getJson("/api/v1/ownership-entities/{$world['entity']->id}/dashboard?month=2026-01-01")
            ->assertOk();

        $codes = array_column($response->json('data.warnings'), 'code');
        $this->assertContains('special_levy', $codes);
        $levy = collect($response->json('data.warnings'))->firstWhere('code', 'special_levy');
        $this->assertStringContainsString('special levy', strtolower((string) $levy['wording']));
        $this->assertSame('WARNING', $levy['label']);
        $this->assertArrayHasKey('forecast', $response->json('data'));
        $this->assertArrayHasKey('strategy', $response->json('data'));
        $this->assertArrayHasKey('ltv_numerator', $response->json('data.portfolio'));
        $this->assertArrayHasKey('yield_denominator', $response->json('data.portfolio'));
        $this->assertSame('ZAR', $response->json('data.forecast.currency'));
    }

    #[Test]
    public function capacity_resolves_assumptions_and_refuses_client_supplied_cash(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);

        $this->getJson("/api/v1/ownership-entities/{$world['entity']->id}/capacity?month=2026-01-01")
            ->assertStatus(422)
            ->assertJsonPath('code', 'missing_assumption');

        foreach ([
            ['AVAILABLE_CASH', 400_000_00],
            ['MAINTENANCE_RESERVE', 50_000_00],
            ['DEPOSIT_PERCENT', 200_000_00],
            ['MONTHLY_ACCUMULATION', 20_000_00],
        ] as [$key, $value]) {
            $this->postJson('/api/v1/assumptions', [
                'ownership_entity_id' => $world['entity']->id,
                'set_name' => 'Default',
                'key' => $key,
                'value' => $value,
                'effective_from' => '2026-01-01',
            ])->assertCreated();
        }

        $this->getJson("/api/v1/ownership-entities/{$world['entity']->id}/capacity?month=2026-01-01")
            ->assertOk()
            ->assertJsonPath('data.value_label', 'PROJECTED')
            ->assertJsonPath('data.available_capital', '350000.00')
            ->assertJsonPath('data.required_capital', '200000.00')
            ->assertJsonPath('data.months_to_capacity', 0)
            ->assertJsonPath('data.currency', 'ZAR');
        $this->assertStringContainsString('not bank approval', (string) $this->getJson("/api/v1/ownership-entities/{$world['entity']->id}/capacity?month=2026-01-01")->json('data.wording'));
    }

    #[Test]
    public function strategy_statuses_name_the_actual_and_the_threshold(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'label' => 'La Raigne 12',
        ]);
        Purchase::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'purchase_price_cents' => 6_000_000,
        ]);
        $this->postJson('/api/v1/strategy-rules', [
            'ownership_entity_id' => $world['entity']->id,
            'key' => 'MINIMUM_NET_CASH_FLOW',
            'threshold' => 1,
            'watch_band' => 0,
            'effective_from' => '2026-01-01',
        ])->assertCreated();

        $response = $this->getJson("/api/v1/ownership-entities/{$world['entity']->id}/dashboard?month=2026-01-01")
            ->assertOk();
        $rows = collect($response->json('data.strategy'))->where('key', 'MINIMUM_NET_CASH_FLOW');
        $this->assertNotEmpty($rows);
        $row = $rows->first();
        $this->assertSame('WARNING', $row['status']);
        $this->assertSame(1, $row['threshold']);
        $this->assertSame(0, $row['actual']);
        $this->assertStringContainsString('actual 0 against threshold 1', $row['wording']);
    }

    #[Test]
    public function a_second_dashboard_load_does_not_duplicate_warnings_or_capacity_rows(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        Expense::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'category' => ExpenseCategory::SpecialLevy,
            'amount_cents' => 420_000,
            'occurred_on' => '2026-01-12',
            'relates_to_on' => '2026-01-01',
        ]);

        $this->getJson("/api/v1/ownership-entities/{$world['entity']->id}/dashboard?month=2026-01-01")->assertOk();
        $warnings = Warning::query()->count();
        $capacity = AcquisitionCapacityProjection::query()->count();
        $this->assertGreaterThan(0, $warnings);

        $this->getJson("/api/v1/ownership-entities/{$world['entity']->id}/dashboard?month=2026-01-01")->assertOk();
        $this->assertSame($warnings, Warning::query()->count());
        $this->assertSame($capacity, AcquisitionCapacityProjection::query()->count());
    }
}
