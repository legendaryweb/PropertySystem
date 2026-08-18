<?php

namespace App\Domain\Financial;

final readonly class FinancialInputs
{
    public const ENTITY_TYPES = ['natural_person', 'company'];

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
    ) {
        $this->assertValid();
    }

    public function assertValid(): void
    {
        foreach ([
            'purchasePrice' => $this->purchasePrice,
            'monthlyRent' => $this->monthlyRent,
            'deposit' => $this->deposit,
            'bondRateAnnual' => $this->bondRateAnnual,
            'monthlyLevies' => $this->monthlyLevies,
            'monthlyRates' => $this->monthlyRates,
            'monthlyInsurance' => $this->monthlyInsurance,
            'vacancyPercent' => $this->vacancyPercent,
            'maintenancePercent' => $this->maintenancePercent,
            'managementPercent' => $this->managementPercent,
            'discountRate' => $this->discountRate,
        ] as $field => $value) {
            if (! is_finite($value)) {
                throw new InvalidFinancialInput("{$field} must be a finite number.");
            }
        }

        if ($this->purchasePrice <= 0) {
            throw new InvalidFinancialInput('purchasePrice must be greater than 0.');
        }

        if ($this->deposit < 0 || $this->deposit > $this->purchasePrice) {
            throw new InvalidFinancialInput('deposit must be between 0 and purchasePrice inclusive.');
        }

        foreach ([
            'monthlyRent' => $this->monthlyRent,
            'monthlyLevies' => $this->monthlyLevies,
            'monthlyRates' => $this->monthlyRates,
            'monthlyInsurance' => $this->monthlyInsurance,
        ] as $field => $value) {
            if ($value < 0) {
                throw new InvalidFinancialInput("{$field} must be greater than or equal to 0.");
            }
        }

        if (! in_array($this->entityType, self::ENTITY_TYPES, true)) {
            throw new InvalidFinancialInput('entityType must be one of: '.implode(', ', self::ENTITY_TYPES).'.');
        }

        foreach ([
            'vacancyPercent' => $this->vacancyPercent,
            'maintenancePercent' => $this->maintenancePercent,
            'managementPercent' => $this->managementPercent,
        ] as $field => $value) {
            if ($value < 0 || $value > 100) {
                throw new InvalidFinancialInput("{$field} must be between 0 and 100.");
            }
        }

        if ($this->bondTermYears < 1) {
            throw new InvalidFinancialInput('bondTermYears must be at least 1.');
        }

        if ($this->bondRateAnnual < 0 || $this->discountRate < 0) {
            throw new InvalidFinancialInput('rates must be greater than or equal to 0.');
        }
    }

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
