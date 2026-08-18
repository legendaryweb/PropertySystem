<?php

namespace Tests\Unit\TaxRules;

use App\Domain\TaxRules\RuleStatus;
use App\Domain\TaxRules\RuleUnit;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class RuleEnumsTest extends UnitTestCase
{
    #[Test]
    public function resolvable_statuses_are_active_and_superseded(): void
    {
        $this->assertSame(
            ['ACTIVE', 'SUPERSEDED'],
            RuleStatus::resolvableValues(),
        );
    }

    #[Test]
    public function structured_units_are_the_three_table_shapes(): void
    {
        $this->assertTrue(RuleUnit::BracketTable->isStructured());
        $this->assertTrue(RuleUnit::AgeBandTable->isStructured());
        $this->assertTrue(RuleUnit::PerMemberTable->isStructured());
        $this->assertFalse(RuleUnit::Zar->isStructured());
        $this->assertFalse(RuleUnit::Percent->isStructured());
    }
}
