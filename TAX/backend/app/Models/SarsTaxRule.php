<?php

namespace App\Models;

use App\Domain\TaxRules\RuleStatus;
use App\Domain\TaxRules\RuleUnit;
use Database\Factories\SarsTaxRuleFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One versioned SARS rule row (K §4.1). Rules are data, never code.
 *
 * @property string $id
 * @property string $rule_id
 * @property string $tax_type
 * @property string $rule_name
 * @property Carbon $effective_from
 * @property Carbon|null $effective_to
 * @property string|null $tax_year
 * @property string|null $value
 * @property RuleUnit|string $unit
 * @property string|null $calculation_method
 * @property string|null $source_url
 * @property string|null $source_document
 * @property Carbon|string|null $source_date
 * @property Carbon|string|null $retrieved_at
 * @property RuleStatus|string $status
 * @property string|null $confidence
 * @property string|null $notes
 * @property string|null $supersedes_rule_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class SarsTaxRule extends Model
{
    /** @use HasFactory<SarsTaxRuleFactory> */
    use HasFactory;

    use HasUuids;

    protected $table = 'sars_tax_rules';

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
        'retrieved_at',
        'status',
        'confidence',
        'notes',
        'supersedes_rule_id',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_to' => 'date',
            'source_date' => 'date',
            'retrieved_at' => 'datetime',
            'status' => RuleStatus::class,
            'unit' => RuleUnit::class,
        ];
    }
}
