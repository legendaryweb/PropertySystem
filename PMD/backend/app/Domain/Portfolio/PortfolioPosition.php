<?php

namespace App\Domain\Portfolio;

use App\Domain\Finance\ValueLabel;

final readonly class PortfolioPosition
{
    public function __construct(
        public string $ownershipEntityId,
        public int $totalAcquisitionCostCents,
        public int $totalValuationCents,
        public int $totalDebtCents,
        public int $totalEquityCents,
        public int $totalRentalCents,
        public int $totalExpensesCents,
        public int $totalNoiCents,
        public int $totalProfitCents,
        public int $totalCashFlowCents,
        public int $ltvBps,
        public int $grossYieldBps,
        public int $netYieldBps,
        public int $debtServiceBps,
        /** @var list<string> */
        public array $includedPropertyIds,
        public ValueLabel $label,
    ) {}
}
