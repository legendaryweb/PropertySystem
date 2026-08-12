<?php

namespace App\Domain\Financial;

final readonly class FinancialInputs
{
    public function __construct(
        public float $purchasePrice,
        public float $monthlyRent,
        public float $deposit,
        public float $bondRateAnnual,
        public int $bondTermYears,
        public float $monthlyLevies,
        public float $monthlyRates,
        public float $monthlyInsurance,
        public float $vacancyPercent,
        public float $maintenancePercent,
        public float $managementPercent,
        public string $entityType = 'natural_person',
        public float $discountRate = 10.0,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'purchase_price' => $this->purchasePrice,
            'monthly_rent' => $this->monthlyRent,
            'deposit' => $this->deposit,
            'bond_rate_annual' => $this->bondRateAnnual,
            'bond_term_years' => $this->bondTermYears,
            'monthly_levies' => $this->monthlyLevies,
            'monthly_rates' => $this->monthlyRates,
            'monthly_insurance' => $this->monthlyInsurance,
            'vacancy_percent' => $this->vacancyPercent,
            'maintenance_percent' => $this->maintenancePercent,
            'management_percent' => $this->managementPercent,
            'entity_type' => $this->entityType,
            'discount_rate' => $this->discountRate,
        ];
    }
}
