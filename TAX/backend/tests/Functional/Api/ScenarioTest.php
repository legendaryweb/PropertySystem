<?php

namespace Tests\Functional\Api;

use App\Models\User;
use Database\Seeders\SarsTaxRuleSeeder;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

/**
 * K §10 — the scenario calculator over real HTTP. Pins the acceptance: raising
 * the rate reduces section 7C exposure *and* increases the lender's taxable
 * interest in the same comparison, and the endpoint presents (never prefers)
 * all four scenarios.
 */
final class ScenarioTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SarsTaxRuleSeeder::class);
        Sanctum::actingAs(User::factory()->create());
    }

    #[Test]
    public function a_scenario_request_returns_four_scenarios_in_order(): void
    {
        $data = $this->postJson('/api/v1/calculations/scenario', $this->payload())
            ->assertOk()
            ->json('data');

        $this->assertSame(['A', 'B', 'C', 'D'], array_column($data['scenarios'], 'scenario'));
        $this->assertSame(0, $data['scenarios'][0]['rate_bps']);
        $this->assertSame(400, $data['scenarios'][1]['rate_bps']);
        $this->assertSame(775, $data['scenarios'][2]['rate_bps']); // official rate at as_of
        $this->assertSame(900, $data['scenarios'][3]['rate_bps']);
        $this->assertSame('PROJECTED', $data['scenarios'][0]['label']);
        $this->assertStringContainsString('simple daily interest', $data['assumptions']);
    }

    #[Test]
    public function raising_the_rate_reduces_7c_exposure_and_raises_taxable_interest(): void
    {
        $scenarios = $this->postJson('/api/v1/calculations/scenario', $this->payload())
            ->assertOk()
            ->json('data.scenarios');

        [$a, $b, $c] = [$scenarios[0], $scenarios[1], $scenarios[2]];

        $this->assertGreaterThan($b['section_7c_deemed_donation_cents'], $a['section_7c_deemed_donation_cents']);
        $this->assertGreaterThan($c['section_7c_deemed_donation_cents'], $b['section_7c_deemed_donation_cents']);

        $this->assertLessThan($b['personal_interest_income_cents'], $a['personal_interest_income_cents']);
        $this->assertLessThan($c['personal_interest_income_cents'], $b['personal_interest_income_cents']);
    }

    #[Test]
    public function a_scenario_requires_a_valid_borrower_type(): void
    {
        $this->postJson('/api/v1/calculations/scenario', $this->payload([
            'borrower_type' => 'partnership',
        ]))
            ->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'principal' => '180000.00',
            'contractual_rate_bps' => 400,
            'user_defined_rate_bps' => 900,
            'from' => '2026-03-01',
            'to' => '2027-02-28',
            'as_of' => '2026-03-01',
            'tax_year' => '2026/27',
            'age_band' => 'under_65',
            'employment_income' => '0.00',
            'other_taxable_income' => '0.00',
            'donations_already_using_exemption' => '0.00',
            'connected_person' => true,
            'borrower_type' => 'company',
        ], $overrides);
    }
}
