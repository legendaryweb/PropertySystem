<?php

namespace App\Domain\Bond;

use App\Domain\Finance\ValueLabel;
use DateTimeImmutable;

final readonly class AmortisationPeriod
{
    public function __construct(
        public DateTimeImmutable $periodStart,
        public DateTimeImmutable $periodEnd,
        public int $openingCents,
        public int $interestCents,
        public int $scheduledRepaymentCents,
        public int $capitalCents,
        public int $additionalCapitalCents,
        public int $advancesCents,
        public int $totalPaymentCents,
        public int $closingCents,
        public ValueLabel $label,
        public int $rateBpsClosing,
    ) {}

    public function withLabel(ValueLabel $label): self
    {
        return new self(
            $this->periodStart,
            $this->periodEnd,
            $this->openingCents,
            $this->interestCents,
            $this->scheduledRepaymentCents,
            $this->capitalCents,
            $this->additionalCapitalCents,
            $this->advancesCents,
            $this->totalPaymentCents,
            $this->closingCents,
            $label,
            $this->rateBpsClosing,
        );
    }
}
