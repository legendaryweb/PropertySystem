<?php

namespace App\Domain\Tax;

/**
 * One labelled figure in a tax-health summary (K §18). A monetary figure
 * carries `cents`; a status/percentage figure carries `text`. Every figure has
 * a value-provenance label; `wording` is mandatory alongside PROJECTED,
 * WARNING and REQUIRES REVIEW figures so a bare number is never rendered
 * (K §18, §21).
 */
final class LabelledFigure
{
    public function __construct(
        public readonly string $key,
        public readonly ValueLabel $label,
        public readonly ?int $cents = null,
        public readonly ?string $text = null,
        public readonly ?string $wording = null,
    ) {}
}
