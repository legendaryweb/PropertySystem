<?php

namespace App\Models;

use App\Domain\TaxRules\RuleProposalStatus;
use App\Domain\TaxRules\RuleUnit;
use Database\Factories\RuleProposalFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A proposed SARS rule awaiting human approval (K §13). Append-only — nothing
 * is deleted and REJECTED proposals are retained (K §16.2).
 *
 * @property string $id
 * @property string $rule_id
 * @property string $tax_type
 * @property string $rule_name
 * @property Carbon $effective_from
 * @property Carbon|null $effective_to
 * @property string|null $tax_year
 * @property string|null $value
 * @property RuleUnit $unit
 * @property string|null $calculation_method
 * @property string $source_url
 * @property string|null $source_document
 * @property Carbon|null $source_date
 * @property string|null $confidence
 * @property string|null $notes
 * @property string|null $supersedes_rule_id
 * @property RuleProposalStatus $status
 * @property int|null $proposed_by
 * @property int|null $approved_by
 * @property int|null $rejected_by
 * @property Carbon|null $decided_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class RuleProposal extends Model
{
    /** @use HasFactory<RuleProposalFactory> */
    use HasFactory;

    use HasUuids;

    protected $table = 'rule_proposals';

    protected $fillable = [
        'rule_id',
        'tax_type',
        'rule_name',
        'effective_from',
        'effective_to',
        'tax_year',
        'value',
        'unit',
        'calculation_method',
        'source_url',
        'source_document',
        'source_date',
        'confidence',
        'notes',
        'supersedes_rule_id',
        'status',
        'proposed_by',
        'approved_by',
        'rejected_by',
        'decided_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_to' => 'date',
            'source_date' => 'date',
            'decided_at' => 'datetime',
            'status' => RuleProposalStatus::class,
            'unit' => RuleUnit::class,
        ];
    }

    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
