<?php

namespace Tests\Functional\Api;

use App\Domain\TaxRules\RuleProposalStatus;
use App\Domain\TaxRules\RuleStatus;
use App\Models\RuleProposal;
use App\Models\SarsTaxRule;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

/**
 * Phase 6.8 (TAX-side) — the proposal/approval workflow (K §13).
 *
 * Pins the guardrails: machines propose PENDING_REVIEW only; non-SARS sources
 * are rejected at validation; the decision endpoints are human-admin-only; and
 * an ACTIVE rule row is written only by a human approval, never by any token
 * ability (K §13.4).
 */
class RuleProposalWorkflowTest extends FunctionalTestCase
{
    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'rule_id' => 'SECTION_7C_OFFICIAL_RATE',
            'tax_type' => 'official_rate',
            'rule_name' => 'Official rate of interest',
            'effective_from' => '2026-06-01',
            'effective_to' => null,
            'tax_year' => null,
            'value' => '8.00',
            'unit' => 'percent',
            'calculation_method' => 'per_period_rate',
            'source_url' => 'https://www.sars.gov.za/legal-pub-irt-03-interest-rates-table-3/',
            'source_document' => 'Interest rates table 3',
            'source_date' => '2026-05-20',
            'confidence' => 'high',
            'notes' => null,
            'supersedes_rule_id' => null,
        ], $overrides);
    }

    /**
     * @param  list<string>  $abilities
     */
    private function bearer(User $user, array $abilities): string
    {
        return $user->createToken('test', $abilities)->plainTextToken;
    }

    #[Test]
    public function a_tax_rules_propose_token_can_submit_a_pending_proposal(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['tax:rules:propose']))
            ->postJson('/api/v1/rules/proposals', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'PENDING_REVIEW')
            ->assertJsonPath('data.rule_id', 'SECTION_7C_OFFICIAL_RATE')
            ->assertJsonPath('data.proposed_by', $user->id);
    }

    #[Test]
    public function a_proposal_is_never_written_active(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['tax:rules:propose']))
            ->postJson('/api/v1/rules/proposals', $this->payload())
            ->assertCreated();

        $this->assertSame(
            RuleProposalStatus::PendingReview,
            RuleProposal::query()->sole()->status,
        );

        // The proposal workflow never creates an ACTIVE rule row on its own.
        $this->assertSame(0, SarsTaxRule::query()->count());
    }

    #[Test]
    public function a_tax_read_token_cannot_propose(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['tax:read']))
            ->postJson('/api/v1/rules/proposals', $this->payload())
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden');
    }

    #[Test]
    public function a_non_sars_source_url_is_rejected_at_validation(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->bearer($user, ['tax:rules:propose']))
            ->postJson('/api/v1/rules/proposals', $this->payload([
                'source_url' => 'https://example.com/sars-rates',
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonPath('errors.source_url.0', 'The source_url must point to a primary SARS source (sars.gov.za).');
    }

    #[Test]
    public function a_non_admin_cannot_list_or_decide_proposals(): void
    {
        $proposal = RuleProposal::factory()->create();
        Sanctum::actingAs(User::factory()->create(['is_admin' => false]));

        $this->getJson('/api/v1/rules/proposals')->assertForbidden();

        $this->postJson("/api/v1/rules/proposals/{$proposal->id}/decision", ['decision' => 'approve'])
            ->assertForbidden();
    }

    #[Test]
    public function a_service_token_cannot_approve_even_with_tax_write(): void
    {
        $proposal = RuleProposal::factory()->create();
        $user = User::factory()->create();

        // The decision endpoints are admin-only; no ability can reach them.
        $this->withToken($this->bearer($user, ['tax:write']))
            ->postJson("/api/v1/rules/proposals/{$proposal->id}/decision", ['decision' => 'approve'])
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden');
    }

    #[Test]
    public function an_admin_approval_writes_an_active_rule_row(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Sanctum::actingAs($admin);

        $proposal = RuleProposal::factory()->create([
            'status' => RuleProposalStatus::PendingReview,
        ]);

        $this->postJson("/api/v1/rules/proposals/{$proposal->id}/decision", ['decision' => 'approve'])
            ->assertOk()
            ->assertJsonPath('data.status', 'APPROVED')
            ->assertJsonPath('data.approved_by', $admin->id);

        $this->assertSame(RuleProposalStatus::Approved, $proposal->fresh()->status);

        $rule = SarsTaxRule::query()->where('rule_id', $proposal->rule_id)->sole();
        $this->assertSame(RuleStatus::Active, $rule->status);
        $this->assertSame('8.00', $rule->value);
    }

    #[Test]
    public function approving_a_newer_rule_supersedes_the_prior_active_row(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Sanctum::actingAs($admin);

        $prior = SarsTaxRule::factory()->create([
            'rule_id' => 'SECTION_7C_OFFICIAL_RATE',
            'status' => RuleStatus::Active,
            'effective_from' => '2025-06-01',
            'effective_to' => null,
            'tax_year' => null,
            'value' => '7.75',
        ]);

        $proposal = RuleProposal::factory()->create([
            'rule_id' => 'SECTION_7C_OFFICIAL_RATE',
            'effective_from' => '2026-06-01',
            'value' => '8.00',
            'status' => RuleProposalStatus::PendingReview,
        ]);

        $this->postJson("/api/v1/rules/proposals/{$proposal->id}/decision", ['decision' => 'approve'])
            ->assertOk();

        $prior->refresh();
        $this->assertSame(RuleStatus::Superseded, $prior->status);
        $this->assertSame('2026-05-31', $prior->effective_to->toDateString());
        $this->assertSame('7.75', $prior->value); // retained, never edited (K §4.2)
    }

    #[Test]
    public function a_rejection_writes_no_active_rule(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Sanctum::actingAs($admin);

        $proposal = RuleProposal::factory()->create();

        $this->postJson("/api/v1/rules/proposals/{$proposal->id}/decision", ['decision' => 'reject'])
            ->assertOk()
            ->assertJsonPath('data.status', 'REJECTED');

        $this->assertSame(RuleProposalStatus::Rejected, $proposal->fresh()->status);
        $this->assertSame(0, SarsTaxRule::query()->count());
    }

    #[Test]
    public function a_decided_proposal_cannot_be_decided_again(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Sanctum::actingAs($admin);

        $proposal = RuleProposal::factory()->create([
            'status' => RuleProposalStatus::Approved,
            'approved_by' => $admin->id,
            'decided_at' => now(),
        ]);

        $this->postJson("/api/v1/rules/proposals/{$proposal->id}/decision", ['decision' => 'reject'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'conflict');
    }
}
