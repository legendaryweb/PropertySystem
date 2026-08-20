<?php

namespace App\Services;

use App\Domain\TaxRules\RuleProposalStatus;
use App\Infrastructure\TaxRules\EloquentTaxRuleRepository;
use App\Models\RuleProposal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The TAX-side proposal/approval workflow (K §13).
 *
 * `propose()` always writes a PENDING_REVIEW row — no caller can nominate a
 * status. `decide()` is the only code path that can produce an ACTIVE
 * `sars_tax_rules` row, and it is only reachable through the admin-gated
 * endpoint; the write itself is delegated to the repository, which is the
 * single writer of that table (K §13.4). Rejected and superseded rows are
 * retained as append-only audit material (K §16.2).
 */
final class RuleProposalService
{
    public function __construct(private readonly EloquentTaxRuleRepository $rules)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function propose(array $data, User $proposer): RuleProposal
    {
        return RuleProposal::query()->create([
            ...$data,
            'status' => RuleProposalStatus::PendingReview,
            'proposed_by' => $proposer->id,
        ]);
    }

    /**
     * @param  'approve'|'reject'  $decision
     */
    public function decide(RuleProposal $proposal, string $decision, User $admin): RuleProposal
    {
        if ($proposal->status !== RuleProposalStatus::PendingReview) {
            throw new RuntimeException("Proposal [{$proposal->id}] has already been decided.");
        }

        return DB::transaction(function () use ($proposal, $decision, $admin): RuleProposal {
            if ($decision === 'reject') {
                $proposal->update([
                    'status' => RuleProposalStatus::Rejected,
                    'rejected_by' => $admin->id,
                    'decided_at' => now(),
                ]);

                return $proposal->fresh();
            }

            $this->rules->activate($proposal);

            $proposal->update([
                'status' => RuleProposalStatus::Approved,
                'approved_by' => $admin->id,
                'decided_at' => now(),
            ]);

            return $proposal->fresh();
        });
    }
}
