<?php

namespace App\Domain\Tax;

final class SlipCatalogueItem
{
    /**
     * @param  list<string>  $aliases
     */
    public function __construct(
        public readonly string $key,
        public readonly array $aliases,
        public readonly SlipKind $kind,
        public readonly SlipItemTreatment $treatment,
        public readonly ?bool $taxable,
        public readonly ?string $taxLineCode,
    ) {}
}
