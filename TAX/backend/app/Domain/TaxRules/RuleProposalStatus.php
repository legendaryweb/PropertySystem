<?php

namespace App\Domain\TaxRules;

/**
 * Lifecycle of a rule proposal (K §13). A proposal is `PendingReview` until a
 * human administrator decides it; it never reaches `Active` itself — approval
 * writes a separate `ACTIVE` row into `sars_tax_rules` (K §13.4). Rejected
 * proposals are retained as audit material (K §16.2).
 */
enum RuleProposalStatus: string
{
    case PendingReview = 'PENDING_REVIEW';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';
}
