<?php

namespace Tests\Integration;

use App\Domain\Tax\LineDirection;
use App\Models\TaxEntity;
use App\Models\TaxLineItem;
use App\Models\TaxProfile;
use App\Models\TaxYear;
use App\Services\YearEndEstimateService;
use Database\Seeders\SarsTaxRuleSeeder;
use DateTimeImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\IntegrationTestCase;

final class YearEndEstimateDirectionTest extends IntegrationTestCase
{
    #[Test]
    public function direction_column_is_non_null_text(): void
    {
        $column = DB::selectOne(
            "SELECT is_nullable, data_type
             FROM information_schema.columns
             WHERE table_schema = 'public'
               AND table_name = 'tax_line_items'
               AND column_name = 'direction'",
        );

        $this->assertNotNull($column);
        $this->assertSame('NO', $column->is_nullable);
        $this->assertSame('character varying', $column->data_type);
    }

    #[Test]
    public function inserting_a_line_without_direction_is_rejected(): void
    {
        $profile = TaxProfile::factory()->create();

        try {
            DB::table('tax_line_items')->insert([
                'id' => (string) Str::uuid(),
                'tax_profile_id' => $profile->id,
                'code' => 'EMPLOYMENT',
                'amount_cents' => 100,
                'occurred_on' => '2026-06-01',
                'status' => 'confirmed',
                'provenance' => 'human',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('a missing direction must violate NOT NULL');
        } catch (QueryException $e) {
            $this->assertStringContainsString('direction', $e->getMessage());
        }
    }

    #[Test]
    public function a_value_outside_the_enum_falls_back_to_the_catalogue_direction(): void
    {
        $this->seed(SarsTaxRuleSeeder::class);
        $year = TaxYear::factory()->create([
            'label' => '2026/27',
            'start_date' => '2026-03-01',
            'end_date' => '2027-02-28',
        ]);
        $entity = TaxEntity::factory()->create(['type' => 'personal']);
        $profile = TaxProfile::factory()->create([
            'tax_entity_id' => $entity->id,
            'tax_year_id' => $year->id,
        ]);
        $item = TaxLineItem::factory()->create([
            'tax_profile_id' => $profile->id,
            'code' => 'EMPLOYMENT',
            'direction' => LineDirection::Inflow,
            'amount_cents' => 350_000_00,
            'status' => 'confirmed',
        ]);

        DB::table('tax_line_items')
            ->where('id', $item->id)
            ->update(['direction' => 'sideways']);

        $estimate = $this->app->make(YearEndEstimateService::class)
            ->forProfile($profile, new DateTimeImmutable('2026-06-15'));

        $this->assertSame(350_000_00, $estimate->incomeCents);
    }
}
