<?php

namespace Tests\Functional\Api;

use App\Models\TaxEntity;
use App\Models\TaxLoan;
use App\Models\TaxProfile;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

/**
 * K §11 — loans over real HTTP: CRUD, grant isolation, and the forecast
 * acceptance that capitalising vs non-capitalising loans diverge.
 */
final class TaxLoanTest extends FunctionalTestCase
{
    #[Test]
    public function creating_a_loan_requires_reference_to_both_entities(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $lender = TaxEntity::factory()->create(['created_by' => $user->id]);
        $borrower = TaxEntity::factory()->create(); // no grant, not the creator

        $this->postJson('/api/v1/tax-loans', $this->payload($lender, $borrower))
            ->assertForbidden();
    }

    #[Test]
    public function a_loan_is_visible_only_to_grantees(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        $loan = $this->loanGrantedTo($owner);

        Sanctum::actingAs($stranger);
        $this->getJson('/api/v1/tax-loans')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/tax-loans/{$loan->id}")->assertNotFound();

        Sanctum::actingAs($owner);
        $this->getJson("/api/v1/tax-loans/{$loan->id}")->assertOk()
            ->assertJsonPath('data.lender_entity_id', $loan->lender_entity_id);
    }

    #[Test]
    public function a_grantee_can_create_and_update_a_loan(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $lender = $this->entityGrantedTo($user);
        $borrower = $this->entityGrantedTo($user);

        $response = $this->postJson('/api/v1/tax-loans', $this->payload($lender, $borrower))
            ->assertCreated()
            ->assertJsonPath('data.principal', '180000.00')
            ->assertJsonPath('data.rate_bps', 400);

        $id = $response->json('data.id');

        $this->patchJson("/api/v1/tax-loans/{$id}", ['rate_bps' => 500])
            ->assertOk()
            ->assertJsonPath('data.rate_bps', 500);
    }

    #[Test]
    public function capitalising_and_non_capitalising_loans_forecast_different_balances(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $nonCapitalising = $this->loanGrantedTo($user, [
            'principal' => '100000.00',
            'rate_bps' => 1200,
            'capitalises_interest' => false,
        ]);
        $capitalising = $this->loanGrantedTo($user, [
            'principal' => '100000.00',
            'rate_bps' => 1200,
            'capitalises_interest' => true,
        ]);

        $non = $this->getJson("/api/v1/tax-loans/{$nonCapitalising->id}/forecast?end_date=2028-02-28")
            ->assertOk()
            ->json('data');
        $cap = $this->getJson("/api/v1/tax-loans/{$capitalising->id}/forecast?end_date=2028-02-28")
            ->assertOk()
            ->json('data');

        // Non-capitalising: balance never moves (no compounding, K §11.2).
        $this->assertSame(10_000_000, $non['final_balance_cents']);
        $this->assertSame(0, $non['total_capitalised_cents']);

        // Capitalising: year-1 interest is added, then year-2 interest accrues
        // on the larger balance — different balance, provably compounding.
        $this->assertSame(11_200_000, $cap['final_balance_cents']);
        $this->assertSame(1_200_000, $cap['total_capitalised_cents']);
        $this->assertSame('PROJECTED', $cap['value_label']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function loanGrantedTo(User $owner, array $overrides = []): TaxLoan
    {
        $lender = $this->entityGrantedTo($owner);
        $borrower = $this->entityGrantedTo($owner);

        return TaxLoan::factory()->create([
            'lender_entity_id' => $lender->id,
            'borrower_entity_id' => $borrower->id,
            'created_by' => $owner->id,
            ...$overrides,
        ]);
    }

    private function entityGrantedTo(User $owner): TaxEntity
    {
        $entity = TaxEntity::factory()->create(['created_by' => $owner->id]);
        $profile = TaxProfile::factory()->create(['tax_entity_id' => $entity->id]);
        $profile->grants()->create(['user_id' => $owner->id, 'grant_level' => 'owner']);

        return $entity;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(TaxEntity $lender, TaxEntity $borrower): array
    {
        return [
            'lender_entity_id' => $lender->id,
            'borrower_entity_id' => $borrower->id,
            'principal' => '180000.00',
            'rate_bps' => 400,
            'accrual_frequency' => 'annual',
            'payment_frequency' => 'annual',
            'capitalises_interest' => false,
            'start_date' => '2026-03-01',
        ];
    }
}
