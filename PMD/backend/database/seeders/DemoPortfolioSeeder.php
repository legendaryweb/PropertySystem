<?php

namespace Database\Seeders;

use App\Models\Assumption;
use App\Models\AssumptionSet;
use App\Models\Bond;
use App\Models\BondMovement;
use App\Models\BondRateChange;
use App\Models\EntityGrant;
use App\Models\Expense;
use App\Models\Lease;
use App\Models\OwnershipEntity;
use App\Models\Property;
use App\Models\Purchase;
use App\Models\RentalReceipt;
use App\Models\StrategyRule;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Valuation;
use App\Services\PropertyPerformanceService;
use DateTimeImmutable;
use Illuminate\Database\Seeder;

/**
 * One captured unit for local use: La Raigne 12, twelve 2026 months.
 * Cents match the independently computed January 12% instalment and L §6 opex.
 */
class DemoPortfolioSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@pmd.local')->first();
        if ($admin === null) {
            return;
        }
        $existing = OwnershipEntity::query()->where('legal_name', 'Personal')->where('created_by', $admin->id)->first();
        if ($existing !== null) {
            $this->ensureConfiguration($existing);
            if (! Property::query()->where('ownership_entity_id', $existing->id)->exists()) {
                $this->captureUnit($existing);
            }

            return;
        }

        $entity = OwnershipEntity::query()->create([
            'kind' => 'personal',
            'legal_name' => 'Personal',
            'created_by' => $admin->id,
            'financial_year_start_month' => 1,
        ]);
        EntityGrant::query()->create([
            'ownership_entity_id' => $entity->id,
            'user_id' => $admin->id,
            'grant_level' => 'owner',
        ]);
        $this->captureUnit($entity);
        $this->ensureConfiguration($entity);
    }

    private function captureUnit(OwnershipEntity $entity): void
    {
        $property = Property::query()->create([
            'ownership_entity_id' => $entity->id,
            'property_uid' => '11111111-1111-4111-8111-111111111012',
            'label' => 'La Raigne 12',
            'erf_number' => '1234',
            'ownership_share_bps' => 10_000,
        ]);
        Purchase::query()->create([
            'ownership_entity_id' => $entity->id,
            'property_id' => $property->id,
            'purchase_price_cents' => 105_000_000,
            'deposit_cents' => 21_000_000,
            'bond_funded_cents' => 84_000_000,
            'purchased_on' => '2025-03-01',
        ]);
        $bond = Bond::query()->create([
            'ownership_entity_id' => $entity->id,
            'property_id' => $property->id,
            'bank' => 'Standard Bank',
            'account_number' => '0001234567',
            'original_principal_cents' => 120_000_000,
            'original_term_months' => 240,
            'payment_day' => 1,
            'scheduled_repayment_cents' => 1_321_301,
            'first_payment_on' => '2026-01-01',
            'rate_type' => 'linked',
        ]);
        BondRateChange::query()->create([
            'ownership_entity_id' => $entity->id,
            'bond_id' => $bond->id,
            'effective_on' => '2025-01-01',
            'rate_bps' => 1_200,
        ]);
        $tenant = Tenant::query()->create([
            'ownership_entity_id' => $entity->id,
            'name' => 'Demo tenant',
        ]);
        $lease = Lease::query()->create([
            'ownership_entity_id' => $entity->id,
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
            'contractual_rent_cents' => 950_000,
            'starts_on' => '2025-03-01',
            'deposit_cents' => 1_900_000,
        ]);

        $performance = app(PropertyPerformanceService::class);
        for ($month = 1; $month <= 12; $month++) {
            $start = sprintf('2026-%02d-01', $month);
            $end = (new DateTimeImmutable($start))->modify('last day of this month')->format('Y-m-d');
            BondMovement::query()->create([
                'ownership_entity_id' => $entity->id,
                'bond_id' => $bond->id,
                'type' => 'scheduled_repayment',
                'amount_cents' => 1_321_301,
                'occurred_on' => $end,
            ]);
            RentalReceipt::query()->create([
                'ownership_entity_id' => $entity->id,
                'lease_id' => $lease->id,
                'received_on' => $start,
                'amount_cents' => 950_000,
                'status' => 'confirmed',
            ]);
            Expense::query()->create([
                'ownership_entity_id' => $entity->id,
                'property_id' => $property->id,
                'category' => 'levy',
                'amount_cents' => 185_000,
                'occurred_on' => $start,
                'relates_to_on' => $start,
                'status' => 'confirmed',
            ]);
            Expense::query()->create([
                'ownership_entity_id' => $entity->id,
                'property_id' => $property->id,
                'category' => 'insurance',
                'amount_cents' => 125_000,
                'occurred_on' => $start,
                'relates_to_on' => $start,
                'status' => 'confirmed',
            ]);
            $performance->forMonth($property, new DateTimeImmutable($start), persist: true);
        }

        Valuation::query()->create([
            'ownership_entity_id' => $entity->id,
            'property_id' => $property->id,
            'amount_cents' => 115_000_000,
            'basis' => 'owner_estimate',
            'valued_on' => '2026-01-01',
        ]);
    }

    private function ensureConfiguration(OwnershipEntity $entity): void
    {
        $set = AssumptionSet::query()->firstOrCreate([
            'ownership_entity_id' => $entity->id,
            'name' => 'Default',
        ]);
        foreach ([
            ['AVAILABLE_CASH', 40_000_000],
            ['MAINTENANCE_RESERVE', 5_000_000],
            ['DEPOSIT_PERCENT', 20_000_000],
            ['MONTHLY_ACCUMULATION', 2_000_000],
            ['ARREARS_TOLERANCE', 0],
            ['EXPENSE_INCREASE_MARGIN', 25_000],
        ] as [$key, $value]) {
            Assumption::query()->firstOrCreate(
                [
                    'ownership_entity_id' => $entity->id,
                    'key' => $key,
                    'effective_from' => '2026-01-01',
                ],
                [
                    'assumption_set_id' => $set->id,
                    'value' => $value,
                ],
            );
        }
        foreach ([
            ['MAXIMUM_LTV', 8_000, 500],
            ['MINIMUM_NET_CASH_FLOW', 0, 100_000],
            ['MINIMUM_NET_YIELD', 500, 100],
            ['MINIMUM_CASH_RESERVE', 5_000_000, 1_000_000],
        ] as [$key, $threshold, $band]) {
            StrategyRule::query()->firstOrCreate(
                [
                    'ownership_entity_id' => $entity->id,
                    'key' => $key,
                    'effective_from' => '2026-01-01',
                ],
                [
                    'threshold' => $threshold,
                    'watch_band' => $band,
                ],
            );
        }
    }
}
