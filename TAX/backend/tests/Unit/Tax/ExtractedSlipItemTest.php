<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\ExtractedSlipItem;
use App\Domain\Tax\SlipItemTreatment;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class ExtractedSlipItemTest extends UnitTestCase
{
    #[Test]
    public function to_array_exposes_the_catalogue_fields_the_review_ui_edits(): void
    {
        $item = new ExtractedSlipItem(
            description: 'Panado',
            quantity: 2,
            lineTotalCents: 4599,
            catalogueKey: 'panado',
            treatment: SlipItemTreatment::NotClaimable,
            taxable: true,
            taxLineCode: 'MEDICAL_QUALIFYING_EXPENSE',
        );

        $this->assertSame([
            'description' => 'Panado',
            'quantity' => 2,
            'line_total_cents' => 4599,
            'catalogue_key' => 'panado',
            'treatment' => 'not_claimable',
            'taxable' => true,
            'tax_line_code' => 'MEDICAL_QUALIFYING_EXPENSE',
        ], $item->toArray());
    }
}
