<?php

namespace App\Domain\Tax;

/**
 * One stored calculation that resolved a SARS rule row (K §16.3). `ruleRowId`
 * is the exact row the calculation read, which is how a later rule change
 * locates it (K §15 item 2). `completed` marks a closed tax year that must
 * never be rewritten.
 */
final class AffectedCalculation
{
    public function __construct(
        public readonly string $label,
        public readonly string $ruleRowId,
        public readonly string $taxYear,
        public readonly bool $completed,
    ) {}
}
