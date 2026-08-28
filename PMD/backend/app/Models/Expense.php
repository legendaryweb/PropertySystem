<?php

namespace App\Models;

use App\Domain\Operations\ExpenseCategory;
use App\Domain\Reference\Checksum;
use App\Support\Dates;
use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property ExpenseCategory $category
 * @property Carbon $occurred_on
 * @property Carbon|null $relates_to_on
 */
class Expense extends Model
{
    /** @use HasFactory<ExpenseFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'property_id',
        'category',
        'amount_cents',
        'occurred_on',
        'relates_to_on',
        'status',
        'checksum',
        'note',
        'document_id',
    ];

    protected function casts(): array
    {
        return [
            'category' => ExpenseCategory::class,
            'amount_cents' => 'integer',
            'occurred_on' => 'date',
            'relates_to_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function materialChecksum(): string
    {
        return Checksum::for([
            'category' => $this->category,
            'amount_cents' => $this->amount_cents,
            'occurred_on' => Dates::iso($this->occurred_on),
            'relates_to_on' => Dates::iso($this->relates_to_on),
            'status' => $this->status,
            'document_id' => $this->document_id,
        ]);
    }
}
