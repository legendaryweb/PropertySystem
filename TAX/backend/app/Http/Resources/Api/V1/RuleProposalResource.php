<?php

namespace App\Http\Resources\Api\V1;

use App\Models\RuleProposal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RuleProposal
 */
class RuleProposalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rule_id' => $this->rule_id,
            'tax_type' => $this->tax_type,
            'rule_name' => $this->rule_name,
            'effective_from' => $this->effective_from->toDateString(),
            'effective_to' => $this->effective_to?->toDateString(),
            'tax_year' => $this->tax_year,
            'value' => $this->value,
            'unit' => $this->unit->value,
            'calculation_method' => $this->calculation_method,
            'source_url' => $this->source_url,
            'source_document' => $this->source_document,
            'source_date' => $this->source_date?->toDateString(),
            'confidence' => $this->confidence,
            'notes' => $this->notes,
            'supersedes_rule_id' => $this->supersedes_rule_id,
            'status' => $this->status->value,
            'proposed_by' => $this->proposed_by,
            'approved_by' => $this->approved_by,
            'rejected_by' => $this->rejected_by,
            'decided_at' => $this->decided_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
