<?php

namespace Tests\Integration;

use App\Models\Bond;
use App\Models\BondMovement;
use App\Models\BondRateChange;
use App\Models\Property;
use App\Services\BondScheduleRecorder;
use App\Services\PropertyPerformanceService;
use App\Services\TaxPublisher;
use DateTimeImmutable;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\IntegrationTestCase;

final class BondInterestPublishTest extends IntegrationTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function persisting_january_cash_flow_publishes_bond_interest_without_a_tax_code(): void
    {
        Http::fake([
            'http://tax.test/api/v1/ingest' => Http::response(['data' => ['id' => 'line-1']], 201),
        ]);
        config([
            'services.tax.base_url' => 'http://tax.test',
            'services.tax.ingest_token' => 'tax-token',
        ]);

        $world = $this->ownerWithEntity();
        $world['entity']->update(['tax_profile_id' => 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa']);
        $v = PmdVectors::JANUARY_2026_12PCT;
        $property = Property::factory()->create(['ownership_entity_id' => $world['entity']->id]);
        $bond = Bond::factory()->create([
            'ownership_entity_id' => $world['entity']->id,
            'property_id' => $property->id,
            'original_principal_cents' => $v['principal_cents'],
            'scheduled_repayment_cents' => $v['scheduled_repayment_cents'],
            'first_payment_on' => '2026-01-01',
        ]);
        BondRateChange::query()->create([
            'ownership_entity_id' => $world['entity']->id,
            'bond_id' => $bond->id,
            'effective_on' => '2025-01-01',
            'rate_bps' => $v['rate_bps'],
        ]);
        BondMovement::query()->create([
            'ownership_entity_id' => $world['entity']->id,
            'bond_id' => $bond->id,
            'type' => 'scheduled_repayment',
            'amount_cents' => $v['scheduled_repayment_cents'],
            'occurred_on' => '2026-01-31',
        ]);

        app(PropertyPerformanceService::class)->forMonth(
            $property,
            new DateTimeImmutable('2026-01-01'),
            persist: true,
        );

        Http::assertSent(function ($request) use ($v) {
            $payload = $request->data();

            return $payload['entity'] === 'bond_interest'
                && $payload['category'] === 'interest'
                && ! isset($payload['code'])
                && $payload['amount_cents'] === $v['interest_cents']
                && strlen((string) $payload['checksum']) === 64;
        });
        $this->assertDatabaseHas('amortisation_periods', [
            'bond_id' => $bond->id,
            'interest_cents' => $v['interest_cents'],
            'capital_cents' => $v['capital_cents'],
        ]);
        $this->assertDatabaseHas('outbox_events', ['entity' => 'bond_interest']);
        $this->assertDatabaseHas('outbox_events', ['entity' => 'bond_capital']);
        $this->assertNotNull(app(TaxPublisher::class));
        $this->assertNotNull(app(BondScheduleRecorder::class));
    }
}
