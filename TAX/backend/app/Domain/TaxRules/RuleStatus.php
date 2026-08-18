<?php

namespace App\Domain\TaxRules;

/**
 * Lifecycle of a versioned SARS rule row (K §4.1).
 *
 * Automation (Hermes / cron) may only write `PendingReview`; only a verified
 * human approval moves a row to `Active` (K §13.4). `Superseded` rows are never
 * edited or deleted — their `effective_to` is closed and their value retained.
 */
enum RuleStatus: string
{
    case PendingReview = 'PENDING_REVIEW';
    case Active = 'ACTIVE';
    case Superseded = 'SUPERSEDED';
    case Rejected = 'REJECTED';
}
