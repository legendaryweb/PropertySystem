<?php

namespace App\Models;

use App\Domain\Tax\SlipItemTreatment;
use Database\Factories\TaxSlipItemFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property SlipItemTreatment $treatment
 * @property bool|null $taxable
 */
class TaxSlipItem extends Model
{
    /** @use HasFactory<TaxSlipItemFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'tax_document_id',
        'sort_order',
        'description',
        'quantity',
        'line_total_cents',
        'catalogue_key',
        'treatment',
        'taxable',
        'tax_line_code',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'quantity' => 'integer',
            'line_total_cents' => 'integer',
            'treatment' => SlipItemTreatment::class,
            'taxable' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<TaxDocument, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(TaxDocument::class, 'tax_document_id');
    }
}
