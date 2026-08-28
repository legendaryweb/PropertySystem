<?php

namespace Database\Factories;

use App\Domain\Tax\SlipItemTreatment;
use App\Models\TaxDocument;
use App\Models\TaxSlipItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaxSlipItem>
 */
class TaxSlipItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tax_document_id' => TaxDocument::factory(),
            'sort_order' => 0,
            'description' => 'Panado',
            'quantity' => 1,
            'line_total_cents' => 4599,
            'catalogue_key' => 'panado',
            'treatment' => SlipItemTreatment::QualifyingMedical,
            'taxable' => true,
            'tax_line_code' => 'MEDICAL_QUALIFYING_EXPENSE',
        ];
    }
}
