<?php

namespace Database\Factories;

use App\Domain\TaxRules\RuleStatus;
use App\Domain\TaxRules\RuleUnit;
use App\Models\SarsTaxRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SarsTaxRule>
 */
class SarsTaxRuleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rule_id' => 'FACTORY_PROBE_RULE',
            'tax_type' => 'personal',
            'rule_name' => 'Factory probe rule',
            'effective_from' => '2026-03-01',
            'effective_to' => '2027-02-28',
            'tax_year' => '2026/27',
            'value' => '1.00',
            'unit' => RuleUnit::Zar,
            'calculation_method' => 'flat_amount',
            'source_url' => 'https://www.sars.gov.za/',
            'source_document' => 'Factory probe',
            'source_date' => '2026-02-25',
            'retrieved_at' => '2026-08-18 00:00:00',
            'status' => RuleStatus::Active,
            'confidence' => 'high',
            'notes' => null,
            'supersedes_rule_id' => null,
        ];
    }

    public function pendingReview(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RuleStatus::PendingReview,
        ]);
    }

    public function superseded(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RuleStatus::Superseded,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RuleStatus::Rejected,
        ]);
    }
}
