<?php

namespace Tests\Unit\Bond;

use App\Domain\Bond\BondReconciliationService;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class BondReconciliationServiceTest extends UnitTestCase
{
    #[Test]
    public function a_matching_statement_raises_nothing(): void
    {
        $this->assertNull((new BondReconciliationService)->compare(119_901_713, 119_901_713));
    }

    #[Test]
    public function a_disagreement_is_always_surfaced_and_never_absorbed(): void
    {
        $item = (new BondReconciliationService)->compare(119_901_713, 119_900_000);

        $this->assertNotNull($item);
        $this->assertSame(-1_713, $item->differenceCents);
        $this->assertStringContainsString('statement is authoritative for the balance', $item->message);
        $this->assertStringContainsString('schedule remains authoritative for the interest/capital split', $item->message);
    }
}
