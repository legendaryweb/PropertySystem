<?php

namespace Tests\Functional\Api;

use App\Models\Property;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

class CalculationTest extends FunctionalTestCase
{
    private function makeProperty(User $user): Property
    {
        return Property::query()->create([
            'user_id' => $user->id,
            'address' => '1 Calc Court',
            'listing_price' => 1_200_000,
        ]);
    }

    #[Test]
    public function financial_calculation_returns_snapshot(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $property = $this->makeProperty($user);

        $this->postJson("/api/v1/calculations/financial/{$property->id}", [
            'purchase_price' => 1_200_000,
            'monthly_rent' => 9_000,
            'deposit' => 120_000,
            'bond_rate_annual' => 10.5,
            'bond_term_years' => 20,
            'monthly_insurance' => 350,
            'vacancy_percent' => 5,
            'maintenance_percent' => 5,
            'management_percent' => 8,
        ])
            ->assertCreated()
            ->assertJsonPath('data.engine', 'financial')
            ->assertJsonPath('data.entity_type', 'property')
            ->assertJsonPath('data.entity_id', $property->id);

        $this->assertDatabaseHas('calculation_snapshots', [
            'engine' => 'financial',
            'entity_id' => $property->id,
        ]);
    }

    #[Test]
    public function financial_calculation_rejects_negative_price_without_snapshot(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $property = $this->makeProperty($user);

        $this->postJson("/api/v1/calculations/financial/{$property->id}", $this->validPayload([
            'purchase_price' => -100,
        ]))
            ->assertUnprocessable();

        $this->assertDatabaseMissing('calculation_snapshots', [
            'engine' => 'financial',
            'entity_id' => $property->id,
        ]);
    }

    #[Test]
    public function financial_calculation_rejects_zero_price_without_snapshot(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $property = $this->makeProperty($user);

        $this->postJson("/api/v1/calculations/financial/{$property->id}", $this->validPayload([
            'purchase_price' => 0,
        ]))
            ->assertUnprocessable();

        $this->assertDatabaseMissing('calculation_snapshots', [
            'engine' => 'financial',
            'entity_id' => $property->id,
        ]);
    }

    #[Test]
    public function omitted_price_and_null_listing_price_is_unprocessable(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $property = Property::query()->create([
            'user_id' => $user->id,
            'address' => '2 Calc Court',
            'listing_price' => null,
        ]);

        $payload = $this->validPayload();
        unset($payload['purchase_price']);

        $this->postJson("/api/v1/calculations/financial/{$property->id}", $payload)
            ->assertUnprocessable();

        $this->assertDatabaseMissing('calculation_snapshots', [
            'engine' => 'financial',
            'entity_id' => $property->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'purchase_price' => 1_200_000,
            'monthly_rent' => 9_000,
            'deposit' => 120_000,
            'bond_rate_annual' => 10.5,
            'bond_term_years' => 20,
            'monthly_insurance' => 350,
            'vacancy_percent' => 5,
            'maintenance_percent' => 5,
            'management_percent' => 8,
        ], $overrides);
    }

    #[Test]
    public function risk_calculation_returns_snapshot(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $property = $this->makeProperty($user);

        $this->postJson("/api/v1/calculations/risk/{$property->id}", [])
            ->assertCreated()
            ->assertJsonPath('data.engine', 'risk')
            ->assertJsonPath('data.entity_id', $property->id);
    }

    #[Test]
    public function investment_calculation_returns_snapshot(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $property = $this->makeProperty($user);

        $this->postJson("/api/v1/calculations/investment/{$property->id}", [
            'net_yield' => 6.5,
            'gross_yield' => 9.0,
            'monthly_cash_flow' => 2_000,
            'risk_score' => 40,
        ])
            ->assertCreated()
            ->assertJsonPath('data.engine', 'investment')
            ->assertJsonPath('data.entity_id', $property->id);
    }
}
