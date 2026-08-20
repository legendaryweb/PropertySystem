<?php

namespace App\Domain\Tax;

use DateTimeImmutable;

/**
 * An approved SARS rule change (K §15, §16.1). Carries the superseded row id,
 * the new row id, the before/after values and the effective date.
 * `retrospective` marks a change whose effective date reaches back into
 * already-closed years — those are flagged for review, never restated.
 */
final class RuleChange
{
    public function __construct(
        public readonly string $ruleId,
        public readonly string $ruleName,
        public readonly string $oldRowId,
        public readonly string $newRowId,
        public readonly string $previousValue,
        public readonly string $newValue,
        public readonly DateTimeImmutable $effectiveFrom,
        public readonly bool $retrospective,
    ) {}
}
