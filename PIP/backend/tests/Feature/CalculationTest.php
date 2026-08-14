<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CalculationTest extends TestCase
{
    use RefreshDatabase;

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
