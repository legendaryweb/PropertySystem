<?php

namespace Tests\Integration;

use App\Domain\TaxRules\RuleProposalStatus;
use App\Domain\TaxRules\RuleStatus;
use App\Models\RuleProposal;
use App\Models\SarsTaxRule;
use App\Models\User;
use App\Services\RuleProposalService;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Support\IntegrationTestCase;

/**
 * RuleProposalService → repository → *_testing DB (K §13). Proves the workflow
 * persistence: proposals are written PENDING_REVIEW only, an approval is the
 * only path that writes an ACTIVE rule row, and superseded rows are closed,
 * never edited or deleted (K §4.2, §16.2).
 */
final class RuleProposalServiceTest extends IntegrationTestCase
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

    #[Test]
    public function propose_always_writes_a_pending_review_row(): void
    {
        $proposer = User::factory()->create();

        $proposal = app(RuleProposalService::class)->propose($this->payload(), $proposer);

        $this->assertSame(RuleProposalStatus::PendingReview, $proposal->status);
        $this->assertSame($proposer->id, $proposal->proposed_by);
        $this->assertSame(0, SarsTaxRule::query()->count());
    }

    #[Test]
    public function an_approval_writes_an_active_rule_and_closes_the_prior_row(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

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

        $decided = app(RuleProposalService::class)->decide($proposal, 'approve', $admin);

        $this->assertSame(RuleProposalStatus::Approved, $decided->status);
        $this->assertSame($admin->id, $decided->approved_by);

        $active = SarsTaxRule::query()->where('rule_id', 'SECTION_7C_OFFICIAL_RATE')
            ->where('status', RuleStatus::Active)->sole();
        $this->assertSame('8.00', $active->value);

        $prior->refresh();
        $this->assertSame(RuleStatus::Superseded, $prior->status);
        $this->assertSame('2026-05-31', $prior->effective_to->toDateString());
        $this->assertSame('7.75', $prior->value);
    }

    #[Test]
    public function a_rejection_writes_no_active_rule(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $proposal = RuleProposal::factory()->create();

        $decided = app(RuleProposalService::class)->decide($proposal, 'reject', $admin);

        $this->assertSame(RuleProposalStatus::Rejected, $decided->status);
        $this->assertSame($admin->id, $decided->rejected_by);
        $this->assertSame(0, SarsTaxRule::query()->count());
    }

    #[Test]
    public function a_decided_proposal_cannot_be_decided_again(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $proposal = RuleProposal::factory()->create([
            'status' => RuleProposalStatus::Approved,
            'approved_by' => $admin->id,
            'decided_at' => now(),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Proposal [{$proposal->id}] has already been decided.");

        app(RuleProposalService::class)->decide($proposal, 'reject', $admin);
    }
}
