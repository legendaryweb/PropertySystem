<?php

namespace Tests\Functional\Api;

use App\Models\TaxEntity;
use App\Models\TaxLoan;
use App\Models\TaxProfile;
use App\Models\TaxYear;
use App\Models\User;
use Database\Seeders\SarsTaxRuleSeeder;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

/**
 * K §17/§18 — the profile tax-health summary over real HTTP. Every figure
 * carries a value label and the REQUIRES REVIEW / WARNING figures carry their
 * wording, so a bare number is never rendered by the SPA.
 */
final class TaxHealthTest extends FunctionalTestCase
{
    #[Test]
    public function a_personal_profile_reports_requires_review_section_7c_and_donations(): void
    {
        $this->seed(SarsTaxRuleSeeder::class);

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $lender = $this->grantedProfile($user, 'personal');
        $borrower = $this->grantedEntity($user, 'business');

        TaxLoan::factory()->create([
            'lender_entity_id' => $lender->entity->id,
            'borrower_entity_id' => $borrower->id,
            'principal' => '180000.00',
            'rate_bps' => 400,
            'start_date' => '2026-03-01',
        ]);

        $data = $this->getJson("/api/v1/tax-profiles/{$lender->id}/tax-health")
            ->assertOk()
            ->json('data');

        $this->assertSame('personal', $data['profile_type']);
        $this->assertSame('2026/27', $data['tax_year']);

        $figures = collect($data['figures']);

        $deemed = $figures->firstWhere('key', 'section_7c_deemed_donation');
        $this->assertSame('REQUIRES REVIEW', $deemed['label']);
        $this->assertIsInt($deemed['cents']);
        $this->assertGreaterThan(0, $deemed['cents']);
        $this->assertStringContainsString('Connected-person status', $deemed['wording']);

        // K §7.1 — the 2026/27 annual exemption is R150,000 (resolved from the
        // catalogue, never a literal in app code).
        $this->assertSame(15_000_000, $figures->firstWhere('key', 'annual_donations_exemption')['cents']);
        $this->assertSame(0, $figures->firstWhere('key', 'taxable_donation')['cents']);
        $this->assertSame('GREEN', $figures->firstWhere('key', 'donations_exemption_utilisation')['text']);

        $warnings = collect($data['warnings']);
        $this->assertTrue($warnings->contains('label', 'REQUIRES REVIEW'));
        $this->assertTrue($warnings->contains('label', 'WARNING'));
    }

    #[Test]
    public function a_business_profile_reports_the_shareholder_loan_balance(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $borrower = $this->grantedProfile($user, 'business');
        $lender = $this->grantedEntity($user, 'personal');

        TaxLoan::factory()->create([
            'lender_entity_id' => $lender->id,
            'borrower_entity_id' => $borrower->entity->id,
            'principal' => '180000.00',
            'rate_bps' => 400,
            'start_date' => '2026-03-01',
        ]);

        $data = $this->getJson("/api/v1/tax-profiles/{$borrower->id}/tax-health")
            ->assertOk()
            ->json('data');

        $this->assertSame('business', $data['profile_type']);

        $balance = collect($data['figures'])->firstWhere('key', 'shareholder_loan_balance');
        $this->assertSame('CALCULATED', $balance['label']);
        $this->assertSame(18_000_000, $balance['cents']);
    }

    #[Test]
    public function tax_health_is_invisible_to_a_stranger(): void
    {
        $owner = User::factory()->create();
        $profile = $this->grantedProfile($owner, 'personal');

        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/v1/tax-profiles/{$profile->id}/tax-health")
            ->assertNotFound();
    }

    private function grantedProfile(User $owner, string $type): TaxProfile
    {
        $profile = TaxProfile::factory()->create([
            'tax_entity_id' => TaxEntity::factory()->create(['type' => $type, 'created_by' => $owner->id]),
            'tax_year_id' => $this->taxYear2026(),
        ]);
        $profile->grants()->create(['user_id' => $owner->id, 'grant_level' => 'owner']);

        return $profile->load('entity');
    }

    private function grantedEntity(User $owner, string $type): TaxEntity
    {
        $entity = TaxEntity::factory()->create(['type' => $type, 'created_by' => $owner->id]);
        $profile = TaxProfile::factory()->create([
            'tax_entity_id' => $entity->id,
            'tax_year_id' => $this->taxYear2026(),
        ]);
        $profile->grants()->create(['user_id' => $owner->id, 'grant_level' => 'owner']);

        return $entity;
    }

    private function taxYear2026(): TaxYear
    {
        return TaxYear::query()->firstOrCreate(
            ['label' => '2026/27'],
            ['start_date' => '2026-03-01', 'end_date' => '2027-02-28'],
        );
    }
}
