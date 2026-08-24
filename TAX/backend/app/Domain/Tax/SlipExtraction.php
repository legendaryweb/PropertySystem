<?php

namespace App\Domain\Tax;

final class SlipExtraction
{
    /**
     * @param  list<ExtractedSlipItem>  $items
     * @param  list<SlipGap>  $gaps
     */
    public function __construct(
        public readonly SlipKind $kind,
        public readonly ?string $supplier,
        public readonly ?string $occurredOn,
        public readonly array $items,
        public readonly ?int $printedTotalCents,
        public readonly array $gaps,
    ) {}

    public function calculatedTotalCents(): int
    {
        $total = 0;
        foreach ($this->items as $item) {
            $total += $item->lineTotalCents;
        }

        return $total;
    }

    public function claimableTotalCents(): int
    {
        $total = 0;
        foreach ($this->items as $item) {
            if ($item->taxable === true) {
                $total += $item->lineTotalCents;
            }
        }

        return $total;
    }
}
