<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\PmdCategoryMapper;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class PmdCategoryMapperTest extends UnitTestCase
{
    #[Test]
    public function operational_categories_map_to_catalogue_codes(): void
    {
        $mapper = new PmdCategoryMapper;

        $this->assertSame('RENTAL', $mapper->codeFor('rental_receipt', 'rental'));
        $this->assertSame('RENTAL_LEVY', $mapper->codeFor('expense', 'levy'));
        $this->assertSame('RENTAL_SPECIAL_LEVY', $mapper->codeFor('expense', 'special_levy'));
        $this->assertSame('RENTAL_RATES', $mapper->codeFor('expense', 'rates'));
        $this->assertSame('RENTAL_REPAIR', $mapper->codeFor('expense', 'repair'));
        $this->assertSame('RENTAL_INSURANCE', $mapper->codeFor('expense', 'insurance'));
        $this->assertSame('RENTAL_INTEREST', $mapper->codeFor('bond_interest', 'interest'));
        $this->assertSame('RENTAL_CAPITAL', $mapper->codeFor('bond_capital', 'capital'));
        $this->assertSame('RENTAL_SOLAR', $mapper->codeFor('improvement', 'solar'));
    }

    #[Test]
    public function an_unknown_pair_throws_rather_than_guessing(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new PmdCategoryMapper)->codeFor('expense', 'not-a-category');
    }
}
