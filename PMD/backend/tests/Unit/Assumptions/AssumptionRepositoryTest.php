<?php

namespace Tests\Unit\Assumptions;

use App\Domain\Assumptions\AssumptionKey;
use App\Domain\Assumptions\InMemoryAssumptionRepository;
use App\Domain\Assumptions\MissingAssumptionException;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class AssumptionRepositoryTest extends UnitTestCase
{
    #[Test]
    public function a_missing_assumption_throws_rather_than_defaulting(): void
    {
        $repo = new InMemoryAssumptionRepository;
        $asAt = new DateTimeImmutable('2026-01-01');

        $this->expectException(MissingAssumptionException::class);
        $this->expectExceptionMessage("No assumption 'BOND_PROJECTION_RATE' resolves for entity entity-1 on 2026-01-01.");

        $repo->get(AssumptionKey::BondProjectionRate, 'entity-1', $asAt);
    }

    #[Test]
    public function the_latest_effective_row_wins_and_later_versions_leave_history_intact(): void
    {
        $repo = new InMemoryAssumptionRepository;
        $repo->put('a1', 'entity-1', AssumptionKey::BondProjectionRate, 1_175, new DateTimeImmutable('2025-01-01'), new DateTimeImmutable('2025-12-31'));
        $repo->put('a2', 'entity-1', AssumptionKey::BondProjectionRate, 1_200, new DateTimeImmutable('2026-01-01'));

        $historical = $repo->get(AssumptionKey::BondProjectionRate, 'entity-1', new DateTimeImmutable('2025-06-01'));
        $current = $repo->get(AssumptionKey::BondProjectionRate, 'entity-1', new DateTimeImmutable('2026-06-01'));

        $this->assertSame('a1', $historical->id);
        $this->assertSame(1_175, $historical->value);
        $this->assertSame('a2', $current->id);
        $this->assertSame(1_200, $current->value);
    }
}
