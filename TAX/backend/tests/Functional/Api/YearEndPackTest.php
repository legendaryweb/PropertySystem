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

final class YearEndPackTest extends FunctionalTestCase
{
    #[Test]
    public function the_pack_names_who_the_year_confirmed_lines_and_the_estimate(): void
    {
        $this->seed(SarsTaxRuleSeeder::class);
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $year = TaxYear::factory()->create([
            'label' => '2026/27',
            'start_date' => '2026-03-01',
            'end_date' => '2027-02-28',
        ]);
        $entity = TaxEntity::factory()->create([
            'type' => 'personal',
            'name' => 'Darren Buckley',
            'created_by' => $user->id,
            'date_of_birth' => '1986-06-15',
        ]);
        $profile = TaxProfile::factory()->create([
            'tax_entity_id' => $entity->id,
            'tax_year_id' => $year->id,
        ]);
        $profile->grants()->create(['user_id' => $user->id, 'grant_level' => 'owner']);

        $v = TaxVectors::YEAR_END_BASIC;
        TaxLineItem::factory()->create([
            'tax_profile_id' => $profile->id,
            'code' => 'EMPLOYMENT',
            'amount_cents' => $v['employment_cents'],
            'status' => 'confirmed',
        ]);

        $this->getJson("/api/v1/tax-profiles/{$profile->id}/year-end-pack")
            ->assertOk()
            ->assertJsonPath('data.who.name', 'Darren Buckley')
            ->assertJsonPath('data.year.label', '2026/27')
            ->assertJsonPath('data.estimate.tax_payable_cents', $v['tax_payable_cents'])
            ->assertJsonPath('data.lines.0.code', 'EMPLOYMENT')
            ->assertJsonPath('data.filing_note', 'TAX prepares this pack. A human files with SARS. There is no eFiling from this system.');
    }

    #[Test]
    public function a_stranger_cannot_read_the_pack(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $entity = TaxEntity::factory()->create(['created_by' => $owner->id]);
        $profile = TaxProfile::factory()->create(['tax_entity_id' => $entity->id]);
        $profile->grants()->create(['user_id' => $owner->id, 'grant_level' => 'owner']);

        Sanctum::actingAs($stranger);
        $this->getJson("/api/v1/tax-profiles/{$profile->id}/year-end-pack")->assertNotFound();
    }
}
