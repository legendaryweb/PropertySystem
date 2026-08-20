<?php

namespace Database\Factories;

use App\Domain\TaxRules\RuleProposalStatus;
use App\Domain\TaxRules\RuleUnit;
use App\Models\RuleProposal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RuleProposal>
 */
class RuleProposalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rule_id' => 'SECTION_7C_OFFICIAL_RATE',
            'tax_type' => 'official_rate',
            'rule_name' => 'Official rate of interest',
            'effective_from' => '2026-06-01',
            'effective_to' => null,
            'tax_year' => null,
            'value' => '8.00',
            'unit' => RuleUnit::Percent,
            'calculation_method' => 'per_period_rate',
            'source_url' => 'https://www.sars.gov.za/legal-pub-irt-03-interest-rates-table-3/',
            'source_document' => 'Interest rates table 3',
            'source_date' => '2026-05-20',
            'confidence' => 'high',
            'notes' => null,
            'supersedes_rule_id' => null,
            'status' => RuleProposalStatus::PendingReview,
            'proposed_by' => null,
            'approved_by' => null,
            'rejected_by' => null,
            'decided_at' => null,
        ];
    }
}
