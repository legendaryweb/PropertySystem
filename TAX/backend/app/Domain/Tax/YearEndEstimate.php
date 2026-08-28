<?php

namespace App\Domain\Tax;

/**
 * Running year-end outcome. Every monetary field is integer cents. `label`
 * is CALCULATED when the engine had complete facts; the application layer
 * may override to PROJECTED / REQUIRES REVIEW when unconfirmed lines exist.
 */
final class YearEndEstimate
{
    /**
     * @param  list<string>  $ruleRowIds
     */
    public function __construct(
        public readonly int $incomeCents,
        public readonly int $deductionCents,
        public readonly int $taxableIncomeCents,
        public readonly int $taxBeforeCreditsCents,
        public readonly int $rebateCents,
        public readonly int $msftcCents,
        public readonly int $amtcCents,
        public readonly int $taxPayableCents,
        public readonly ValueLabel $label,
        public readonly array $ruleRowIds,
        public readonly ?string $wording,
    ) {}
}
