<?php

namespace Tests\Integration;

use App\Domain\Assumptions\AssumptionKey;
use App\Domain\Assumptions\MissingAssumptionException;
use App\Infrastructure\Assumptions\EloquentAssumptionRepository;
use App\Models\Assumption;
use App\Models\AssumptionSet;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\IntegrationTestCase;

final class AssumptionRepositoryTest extends IntegrationTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function a_missing_row_throws_rather_than_defaulting(): void
    {
        $world = $this->ownerWithEntity();
        $repo = new EloquentAssumptionRepository;

        $this->expectException(MissingAssumptionException::class);
        $repo->get(AssumptionKey::BondProjectionRate, $world['entity']->id, new DateTimeImmutable('2026-01-01'));
    }

    #[Test]
    public function a_later_version_leaves_the_historical_resolution_intact(): void
    {
        $world = $this->ownerWithEntity();
        $set = AssumptionSet::query()->create([
            'ownership_entity_id' => $world['entity']->id,
            'name' => 'Default',
        ]);
        Assumption::query()->create([
            'ownership_entity_id' => $world['entity']->id,
            'assumption_set_id' => $set->id,
            'key' => AssumptionKey::BondProjectionRate,
            'value' => 1_175,
            'effective_from' => '2025-01-01',
            'effective_until' => '2025-12-31',
        ]);
        Assumption::query()->create([
            'ownership_entity_id' => $world['entity']->id,
            'assumption_set_id' => $set->id,
            'key' => AssumptionKey::BondProjectionRate,
            'value' => 1_200,
            'effective_from' => '2026-01-01',
        ]);

        $repo = new EloquentAssumptionRepository;
        $historical = $repo->get(AssumptionKey::BondProjectionRate, $world['entity']->id, new DateTimeImmutable('2025-06-01'));
        $current = $repo->get(AssumptionKey::BondProjectionRate, $world['entity']->id, new DateTimeImmutable('2026-06-01'));

        $this->assertSame(1_175, $historical->value);
        $this->assertSame(1_200, $current->value);
        $this->assertNotSame($historical->id, $current->id);
    }
}
