<?php

namespace Tests\Integration;

use App\Domain\CashFlow\PropertyCashFlowEngine;
use App\Domain\Finance\PeriodKind;
use App\Domain\Finance\ValueLabel;
use App\Models\FinancialPeriod;
use App\Models\Property;
use App\Services\FinancialPeriodRecorder;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\IntegrationTestCase;

final class FinancialPeriodRecorderTest extends IntegrationTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function recording_an_actual_supersedes_the_projection_and_keeps_it_queryable(): void
    {
        $world = $this->ownerWithEntity();
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $v = PmdVectors::CASH_FLOW_L61;
        $engine = new PropertyCashFlowEngine;
        $recorder = new FinancialPeriodRecorder;
        $month = new DateTimeImmutable('2026-01-01');

        $projected = $engine->compute(
            $v['contractual_rental_cents'],
            0,
            0,
            0,
            $v['operating_expenses_cents'],
            $v['bond_interest_cents'],
            $v['bond_capital_cents'],
            0,
            $v['total_bond_payment_cents'],
            ValueLabel::Projected,
        );
        $actual = $engine->compute(
            $v['contractual_rental_cents'],
            0,
            0,
            0,
            $v['operating_expenses_cents'],
            $v['bond_interest_cents'],
            $v['bond_capital_cents'],
            0,
            $v['total_bond_payment_cents'],
            ValueLabel::Actual,
        );

        $projRow = $recorder->record($property, $month, $projected, PeriodKind::Projected);
        $actRow = $recorder->record($property, $month, $actual, PeriodKind::Current);

        $this->assertDatabaseHas('financial_periods', [
            'id' => $projRow->id,
            'kind' => 'projected',
            'superseded_by' => $actRow->id,
        ]);
        $this->assertDatabaseHas('financial_periods', [
            'id' => $actRow->id,
            'kind' => 'current',
            'superseded_by' => null,
        ]);
        $this->assertSame(2, FinancialPeriod::query()->count());
        $this->assertSame($v['profit_cents'], $projRow->fresh()->figures['profit_after_interest_cents']);
    }
}
