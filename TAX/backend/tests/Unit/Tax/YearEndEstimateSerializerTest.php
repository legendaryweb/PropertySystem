<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\ValueLabel;
use App\Domain\Tax\YearEndEstimate;
use App\Domain\Tax\YearEndEstimateSerializer;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class YearEndEstimateSerializerTest extends UnitTestCase
{
    #[Test]
    public function to_array_is_the_pack_payload_shape_in_integer_cents(): void
    {
        $estimate = new YearEndEstimate(
            incomeCents: 350_000_00,
            deductionCents: 12_000_00,
            taxableIncomeCents: 338_000_00,
            taxBeforeCreditsCents: 45_000_00,
            rebateCents: 17_235_00,
            msftcCents: 3_648_00,
            amtcCents: 0,
            taxPayableCents: 24_117_00,
            label: ValueLabel::Calculated,
            ruleRowIds: ['rebates-primary', 'msftc-2027'],
            wording: 'Confirmed lines only.',
        );

        $this->assertSame([
            'income_cents' => 350_000_00,
            'deduction_cents' => 12_000_00,
            'taxable_income_cents' => 338_000_00,
            'tax_before_credits_cents' => 45_000_00,
            'rebate_cents' => 17_235_00,
            'msftc_cents' => 3_648_00,
            'amtc_cents' => 0,
            'tax_payable_cents' => 24_117_00,
            'value_label' => 'CALCULATED',
            'rule_row_ids' => ['rebates-primary', 'msftc-2027'],
            'wording' => 'Confirmed lines only.',
        ], YearEndEstimateSerializer::toArray($estimate));
    }
}
