<?php

namespace Tests\Functional\Api;

use App\Models\TaxEntity;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

final class TaxpayerAttributesTest extends FunctionalTestCase
{
    #[Test]
    public function the_creator_can_record_date_of_birth_disability_and_medical_scheme(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $created = $this->postJson('/api/v1/tax-entities', [
            'type' => 'personal',
            'name' => 'Darren Buckley',
            'date_of_birth' => '1982-04-12',
            'has_disability' => true,
            'medical_scheme_member_months' => 12,
            'medical_scheme_dependants' => 2,
        ])->assertCreated();

        $id = $created->json('data.id');
        $created->assertJsonPath('data.date_of_birth', '1982-04-12')
            ->assertJsonPath('data.has_disability', true)
            ->assertJsonPath('data.medical_scheme_member_months', 12)
            ->assertJsonPath('data.medical_scheme_dependants', 2);

        $this->patchJson("/api/v1/tax-entities/{$id}", ['has_disability' => false])
            ->assertOk()
            ->assertJsonPath('data.has_disability', false);
    }

    #[Test]
    public function a_platform_admin_without_a_grant_cannot_read_taxpayer_attributes(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $entity = TaxEntity::factory()->create([
            'created_by' => $owner->id,
            'date_of_birth' => '1982-04-12',
            'has_disability' => true,
        ]);

        Sanctum::actingAs($admin);
        $this->getJson("/api/v1/tax-entities/{$entity->id}")->assertNotFound();
        $this->getJson('/api/v1/tax-entities')->assertOk()->assertJsonCount(0, 'data');
    }

    #[Test]
    public function medical_scheme_months_cannot_exceed_a_year(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/tax-entities', [
            'type' => 'personal',
            'name' => 'Over months',
            'medical_scheme_member_months' => 13,
        ])->assertStatus(422)->assertJsonPath('code', 'validation_failed');
    }

    #[Test]
    public function married_status_requires_the_itr12_nature_of_marriage(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/tax-entities', [
            'type' => 'personal',
            'name' => 'No marriage type',
            'marital_status' => 'married',
        ])->assertStatus(422)->assertJsonPath('code', 'validation_failed');

        $this->postJson('/api/v1/tax-entities', [
            'type' => 'personal',
            'name' => 'In community',
            'identity_number' => '8204125800083',
            'marital_status' => 'married',
            'marriage_type' => 'in_community_of_property',
        ])->assertCreated()
            ->assertJsonPath('data.marital_status', 'married')
            ->assertJsonPath('data.marriage_type', 'in_community_of_property')
            ->assertJsonPath('data.identity_number', '8204125800083');
    }

    #[Test]
    public function never_married_clears_marriage_type(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $id = $this->postJson('/api/v1/tax-entities', [
            'type' => 'personal',
            'name' => 'Was married',
            'marital_status' => 'married',
            'marriage_type' => 'out_of_community',
        ])->assertCreated()->json('data.id');

        $this->patchJson("/api/v1/tax-entities/{$id}", [
            'marital_status' => 'never_married',
        ])->assertOk()
            ->assertJsonPath('data.marital_status', 'never_married')
            ->assertJsonPath('data.marriage_type', null);
    }
}
