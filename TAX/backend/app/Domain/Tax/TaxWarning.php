<?php

namespace App\Domain\Tax;

/**
 * One hedged warning for the tax-health dashboard (K §13.6, §17). The text is
 * always hedged — "projected", "approximately", "currently configured", "may"
 * — which is a requirement, not a stylistic choice (K §18).
 */
final class TaxWarning
{
    public function __construct(
        public readonly string $message,
        public readonly ValueLabel $label = ValueLabel::Warning,
    ) {}
}
