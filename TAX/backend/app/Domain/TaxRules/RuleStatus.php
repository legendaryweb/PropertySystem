<?php

namespace App\Domain\TaxRules;

/**
 * Lifecycle of a versioned SARS rule row (K §4.1).
 *
 * Automation (Hermes / cron) may only write `PendingReview`; only a verified
 * human approval moves a row to `Active` (K §13.4). `Superseded` rows are
 * never edited or deleted — their `effective_to` is closed and their value is
 * retained so a historical date still resolves (K §4.2 rules 1 and 3).
 */
enum RuleStatus: string
{
    case PendingReview = 'PENDING_REVIEW';
    case Active = 'ACTIVE';
    case Superseded = 'SUPERSEDED';
    case Rejected = 'REJECTED';

    /**
     * Statuses that may produce a calculation. Proposals and rejections never
     * resolve, even when their dates overlap an ACTIVE row.
     *
     * @return list<self>
     */
    public static function resolvable(): array
    {
        return [self::Active, self::Superseded];
    }

    /**
     * @return list<string>
     */
    public static function resolvableValues(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::resolvable());
    }
}
