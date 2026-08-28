<?php

namespace App\Domain\Tax;

final class ExtractedSlipItem
{
    public function __construct(
        public readonly string $description,
        public readonly int $quantity,
        public readonly int $lineTotalCents,
        public readonly ?string $catalogueKey,
        public readonly SlipItemTreatment $treatment,
        public readonly ?bool $taxable,
        public readonly ?string $taxLineCode,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'description' => $this->description,
            'quantity' => $this->quantity,
            'line_total_cents' => $this->lineTotalCents,
            'catalogue_key' => $this->catalogueKey,
            'treatment' => $this->treatment->value,
            'taxable' => $this->taxable,
            'tax_line_code' => $this->taxLineCode,
        ];
    }
}
