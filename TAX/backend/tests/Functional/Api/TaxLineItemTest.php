<?php

namespace Tests\Functional\Api;

use App\Models\TaxEntity;
use App\Models\TaxLineItem;
use App\Models\TaxProfile;
use App\Models\TaxYear;
use App\Models\User;
use Database\Seeders\SarsTaxRuleSeeder;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\TaxVectors;
use Tests\Support\FunctionalTestCase;

final class TaxLineItemTest extends FunctionalTestCase
{
    #[Test]
    public function a_human_confirms_a_proposed_line_before_it_enters_the_estimate(): void
    {
        $this->seed(SarsTaxRuleSeeder::class);
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $profile = $this->personalProfile($user);
        $v = TaxVectors::YEAR_END_BASIC;

        $created = $this->postJson('/api/v1/tax-line-items', [
            'tax_profile_id' => $profile->id,
            'code' => 'EMPLOYMENT',
            'amount_cents' => $v['employment_cents'],
            'occurred_on' => '2026-06-01',
        ])->assertCreated()->assertJsonPath('data.status', 'proposed');

        $id = $created->json('data.id');

        $this->getJson("/api/v1/tax-profiles/{$profile->id}/estimate")
            ->assertOk()
            ->assertJsonPath('data.income_cents', 0)
            ->assertJsonPath('data.value_label', 'PROJECTED');

        $this->postJson("/api/v1/tax-line-items/{$id}/confirm")
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->getJson("/api/v1/tax-profiles/{$profile->id}/estimate")
            ->assertOk()
            ->assertJsonPath('data.income_cents', $v['employment_cents'])
            ->assertJsonPath('data.tax_payable_cents', $v['tax_payable_cents'])
            ->assertJsonPath('data.value_label', 'CALCULATED');
    }

    #[Test]
    public function a_stranger_cannot_confirm_another_users_line(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $profile = $this->personalProfile($owner);
        $item = TaxLineItem::factory()->create([
            'tax_profile_id' => $profile->id,
            'status' => 'proposed',
        ]);

        Sanctum::actingAs($stranger);
        $this->postJson("/api/v1/tax-line-items/{$item->id}/confirm")->assertNotFound();
        $this->getJson("/api/v1/tax-line-items/{$item->id}")->assertNotFound();
    }

    #[Test]
    public function an_unknown_catalogue_code_is_rejected(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $profile = $this->personalProfile($user);

        $this->postJson('/api/v1/tax-line-items', [
            'tax_profile_id' => $profile->id,
            'code' => 'NOT_A_CODE',
            'amount_cents' => 100,
            'occurred_on' => '2026-06-01',
        ])->assertStatus(422);
    }

    #[Test]
    public function the_catalogue_exposes_itr12_sections_for_expected_fields(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/tax-line-codes')
            ->assertOk()
            ->assertJsonFragment([
                'code' => 'EMPLOYMENT',
                'itr12_section' => 'irp5',
                'label' => 'Income received (IRP5 / IT3(a))',
            ])
            ->assertJsonFragment([
                'code' => 'RENTAL',
                'itr12_section' => 'rental',
            ]);
    }

    private function personalProfile(User $owner): TaxProfile
    {
        $year = TaxYear::factory()->create([
            'label' => '2026/27',
            'start_date' => '2026-03-01',
            'end_date' => '2027-02-28',
        ]);
        $entity = TaxEntity::factory()->create([
            'type' => 'personal',
            'created_by' => $owner->id,
            'date_of_birth' => '1986-06-15',
        ]);
        $profile = TaxProfile::factory()->create([
            'tax_entity_id' => $entity->id,
            'tax_year_id' => $year->id,
        ]);
        $profile->grants()->create(['user_id' => $owner->id, 'grant_level' => 'owner']);

        return $profile;
    }
}
