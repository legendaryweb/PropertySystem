<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\LineCatalogue;
use App\Domain\Tax\LineDirection;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class LineCatalogueTest extends UnitTestCase
{
    #[Test]
    public function the_production_catalogue_contains_medical_and_property_codes(): void
    {
        $catalogue = LineCatalogue::fromFile(
            dirname(__DIR__, 3).'/database/data/tax_line_catalogue.json',
        );

        $interest = $catalogue->get('RENTAL_INTEREST');
        $this->assertSame(LineDirection::Outflow, $interest->direction);
        $this->assertTrue($interest->deductible);

        $capital = $catalogue->get('RENTAL_CAPITAL');
        $this->assertFalse($capital->deductible);

        $medical = $catalogue->get('MEDICAL_QUALIFYING_EXPENSE');
        $this->assertTrue($medical->allowedFor('personal'));
        $this->assertFalse($medical->allowedFor('business'));

        $employment = $catalogue->get('EMPLOYMENT');
        $this->assertSame('irp5', $employment->itr12Section);
        $this->assertSame('rental', $catalogue->get('RENTAL')->itr12Section);
    }

    #[Test]
    public function an_unknown_code_throws_rather_than_defaulting(): void
    {
        $catalogue = LineCatalogue::fromFile(
            dirname(__DIR__, 3).'/database/data/tax_line_catalogue.json',
        );

        $this->expectException(InvalidArgumentException::class);
        $catalogue->get('NOT_A_CODE');
    }
}
