<?php

namespace Tests\Functional\Api;

use App\Models\TaxEntity;
use App\Models\TaxLoan;
use App\Models\TaxProfile;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

final class TaxLoanMovementWriteTest extends FunctionalTestCase
{
    #[Test]
    public function a_grantee_can_append_a_repayment(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $loan = $this->loanGrantedTo($user);

        $this->postJson("/api/v1/tax-loans/{$loan->id}/movements", [
            'type' => 'repayment',
            'amount_cents' => 50_000,
            'occurred_on' => '2026-09-01',
            'note' => 'Partial repayment',
        ])->assertCreated()
            ->assertJsonPath('data.type', 'repayment')
            ->assertJsonPath('data.amount_cents', 50_000);

        $this->getJson("/api/v1/tax-loans/{$loan->id}")
            ->assertOk()
            ->assertJsonPath('data.movements.0.amount_cents', 50_000);
    }

    #[Test]
    public function a_stranger_cannot_append_a_movement(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $loan = $this->loanGrantedTo($owner);

        Sanctum::actingAs($stranger);
        $this->postJson("/api/v1/tax-loans/{$loan->id}/movements", [
            'type' => 'advance',
            'amount_cents' => 10_000,
            'occurred_on' => '2026-09-01',
        ])->assertNotFound();
    }

    private function loanGrantedTo(User $owner): TaxLoan
    {
        $lender = $this->entityGrantedTo($owner);
        $borrower = $this->entityGrantedTo($owner);

        return TaxLoan::factory()->create([
            'lender_entity_id' => $lender->id,
            'borrower_entity_id' => $borrower->id,
            'created_by' => $owner->id,
        ]);
    }

    private function entityGrantedTo(User $owner): TaxEntity
    {
        $entity = TaxEntity::factory()->create(['created_by' => $owner->id]);
        $profile = TaxProfile::factory()->create(['tax_entity_id' => $entity->id]);
        $profile->grants()->create(['user_id' => $owner->id, 'grant_level' => 'owner']);

        return $entity;
    }
}
