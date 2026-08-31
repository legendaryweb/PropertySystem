<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\SlipExtractionEngine;
use App\Domain\Tax\SlipGap;
use App\Domain\Tax\SlipItemTreatment;
use App\Domain\Tax\SlipKind;
use App\Domain\Tax\SlipMoney;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class SlipExtractionEngineTest extends UnitTestCase
{
    #[Test]
    public function a_clicks_till_identifies_medical_items_and_a_year_total(): void
    {
        $extraction = $this->engine()->extract(
            'Clicks-Centurion.jpg',
            "Clicks\n12/08/2026\nPanado 45.99\nStill water 18.00\nTOTAL 63.99",
        );

        $this->assertSame(SlipKind::Medical, $extraction->kind);
        $this->assertSame('Clicks', $extraction->supplier);
        $this->assertSame('2026-08-12', $extraction->occurredOn);
        $this->assertCount(2, $extraction->items);
        $this->assertSame('Panado', $extraction->items[0]->description);
        $this->assertSame(4599, $extraction->items[0]->lineTotalCents);
        $this->assertTrue($extraction->items[0]->taxable);
        $this->assertSame('MEDICAL_QUALIFYING_EXPENSE', $extraction->items[0]->taxLineCode);
        $this->assertSame(SlipItemTreatment::NotClaimable, $extraction->items[1]->treatment);
        $this->assertSame(1800, $extraction->items[1]->lineTotalCents);
        $this->assertFalse($extraction->items[1]->taxable);
        $this->assertSame(6399, $extraction->calculatedTotalCents());
        $this->assertSame(4599, $extraction->claimableTotalCents());
        $this->assertSame(6399, $extraction->printedTotalCents);
        $this->assertSame([], $extraction->gaps);
    }

    #[Test]
    public function a_chamberlains_till_is_a_property_repair(): void
    {
        $extraction = $this->engine()->extract(
            'Chamberlains.pdf',
            "Chamberlains Centurion\n15/03/2026\nPlascon paint 399.00\nTOTAL 399.00",
        );

        $this->assertSame(SlipKind::Property, $extraction->kind);
        $this->assertSame('Chamberlains', $extraction->supplier);
        $this->assertSame('2026-03-15', $extraction->occurredOn);
        $this->assertSame(39900, $extraction->items[0]->lineTotalCents);
        $this->assertSame('RENTAL_REPAIR', $extraction->items[0]->taxLineCode);
        $this->assertSame([], $extraction->gaps);
    }

    #[Test]
    public function a_filename_only_clicks_photo_records_what_is_missing(): void
    {
        $extraction = $this->engine()->extract('Clicks-receipt.jpg', '');

        $this->assertSame(SlipKind::Medical, $extraction->kind);
        $this->assertSame('Clicks', $extraction->supplier);
        $this->assertNull($extraction->occurredOn);
        $this->assertSame([], $extraction->items);
        $this->assertSame(
            [SlipGap::MissingDate, SlipGap::MissingItems],
            $extraction->gaps,
        );
    }

    #[Test]
    public function an_unknown_slip_is_flagged_instead_of_guessing(): void
    {
        $extraction = $this->engine()->extract('mystery.pdf', '');

        $this->assertSame(SlipKind::Unknown, $extraction->kind);
        $this->assertNull($extraction->supplier);
        $this->assertContains(SlipGap::MissingKind, $extraction->gaps);
        $this->assertContains(SlipGap::MissingSupplier, $extraction->gaps);
        $this->assertContains(SlipGap::MissingDate, $extraction->gaps);
        $this->assertContains(SlipGap::MissingItems, $extraction->gaps);
    }

    #[Test]
    public function bronberrick_and_unitas_are_medical_suppliers(): void
    {
        $this->assertSame(SlipKind::Medical, $this->engine()->extract('Bronberick-pharmacy.jpg', '')->kind);
        $this->assertSame('Unitas Hospital', $this->engine()->extract('Unitas-invoice.pdf', '')->supplier);
        $this->assertSame(SlipKind::Medical, $this->engine()->extract('Dis-Chem-Irene.jpg', '')->kind);
    }

    #[Test]
    public function printed_total_mismatch_is_a_gap(): void
    {
        $extraction = $this->engine()->extract(
            'Clicks.jpg',
            "Clicks\n12/08/2026\nPanado 45.99\nTOTAL 10.00",
        );

        $this->assertContains(SlipGap::TotalMismatch, $extraction->gaps);
        $this->assertSame(4599, $extraction->calculatedTotalCents());
        $this->assertSame(1000, $extraction->printedTotalCents);
    }

    #[Test]
    public function rands_parse_to_exact_cents(): void
    {
        $this->assertSame(4599, SlipMoney::randsToCents('45.99'));
        $this->assertSame(4599, SlipMoney::randsToCents('R 45,99'));
        $this->assertSame(39900, SlipMoney::randsToCents('399.00'));
        $this->assertSame(950_000, SlipMoney::randsToCents('9 500,00'));
        $this->assertSame(950_000, SlipMoney::randsToCents("9\u{00A0}500,00"));
    }

    private function engine(): SlipExtractionEngine
    {
        return SlipExtractionEngine::fromDataDir(dirname(__DIR__, 3).'/database/data');
    }
}
