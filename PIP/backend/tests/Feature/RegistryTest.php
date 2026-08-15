<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\Registry\RegistryProperty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Phase 3.1 — property registry (deliverable E §3): resolution rules, the
 * no-foreign-key discipline, and migration reversibility.
 */
class RegistryTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $claims
     * @return TestResponse
     */
    private function resolve(array $claims)
    {
        return $this->postJson('/registry/resolve', $claims);
    }

    private function actingUser(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    #[Test]
    public function it_resolves_the_same_physical_unit_to_one_uid(): void
    {
        $this->actingUser();

        $claims = [
            'scheme_number' => 'SS123/2005',
            'unit_number' => '12',
            'address' => 'Unit 12, Die Hoewes Park',
        ];

        $first = $this->resolve($claims);
        $second = $this->resolve($claims);

        $first->assertOk();
        $second->assertOk();

        $this->assertSame($first->json('data.property_uid'), $second->json('data.property_uid'));
        $this->assertFalse($first->json('data.matched'));
        $this->assertTrue($second->json('data.matched'));
        $this->assertSame('strong', $second->json('data.resolved_by'));
        $this->assertSame(1, RegistryProperty::query()->count());
    }

    #[Test]
    public function it_matches_exact_on_source_and_source_ref(): void
    {
        $this->actingUser();

        $first = $this->resolve(['source' => 'property24', 'source_ref' => 'P24-1', 'address' => 'A']);
        $second = $this->resolve(['source' => 'property24', 'source_ref' => 'P24-1', 'address' => 'B']);

        $this->assertSame($first->json('data.property_uid'), $second->json('data.property_uid'));
        $this->assertTrue($second->json('data.matched'));
        $this->assertSame('exact', $second->json('data.resolved_by'));
    }

    #[Test]
    public function it_matches_exact_on_title_deed_number_after_normalisation(): void
    {
        $this->actingUser();

        $first = $this->resolve(['title_deed_number' => 'T1234/2020', 'address' => 'A']);
        $second = $this->resolve(['title_deed_number' => 'T 1234 / 2020', 'address' => 'B']);

        $this->assertSame($first->json('data.property_uid'), $second->json('data.property_uid'));
        $this->assertTrue($second->json('data.matched'));
        $this->assertSame('exact', $second->json('data.resolved_by'));
    }

    #[Test]
    public function it_matches_strong_on_erf_number_and_municipality(): void
    {
        $this->actingUser();

        $first = $this->resolve(['erf_number' => '1234', 'municipality' => 'City of Tshwane', 'address' => 'A']);
        $second = $this->resolve(['erf_number' => '1234', 'municipality' => 'city of tshwane', 'address' => 'B']);

        $this->assertSame($first->json('data.property_uid'), $second->json('data.property_uid'));
        $this->assertSame('strong', $second->json('data.resolved_by'));
    }

    #[Test]
    public function it_matches_strong_on_scheme_name_unit_and_suburb_after_normalisation(): void
    {
        $this->actingUser();

        $first = $this->resolve([
            'scheme_name' => 'Die Hoewes Park',
            'unit_number' => 'Unit 12',
            'suburb' => 'Die Hoewes',
            'address' => 'Unit 12, Die Hoewes Park',
        ]);
        $second = $this->resolve([
            'scheme_name' => 'Die Hoewes Park Estate',
            'unit_number' => '12',
            'suburb' => 'Die Hoewes',
            'address' => '12 Die Hoewes Park Estate, Centurion',
        ]);

        $this->assertSame($first->json('data.property_uid'), $second->json('data.property_uid'));
        $this->assertSame('strong', $second->json('data.resolved_by'));
    }

    #[Test]
    public function it_mints_a_new_uid_when_nothing_matches(): void
    {
        $this->actingUser();

        $first = $this->resolve(['address' => '1 Test Road']);
        $second = $this->resolve(['address' => '2 Test Road']);

        $this->assertNotSame($first->json('data.property_uid'), $second->json('data.property_uid'));
        $this->assertFalse($first->json('data.matched'));
        $this->assertSame('new', $first->json('data.resolved_by'));
        $this->assertSame(2, RegistryProperty::query()->count());
    }

    #[Test]
    public function it_does_not_merge_properties_on_address_alone(): void
    {
        $this->actingUser();

        $first = $this->resolve(['address' => 'Unit 12, Die Hoewes Park, Centurion']);
        $second = $this->resolve(['address' => 'Unit 12, Die Hoewes Pk']);

        $this->assertNotSame($first->json('data.property_uid'), $second->json('data.property_uid'));
        $this->assertSame(2, RegistryProperty::query()->count());
    }

    #[Test]
    public function it_adopts_a_proposed_uid_only_when_minting_new(): void
    {
        $this->actingUser();

        $proposed = (string) Str::uuid7();

        $minted = $this->resolve(['address' => 'A', 'proposed_uid' => $proposed]);
        $this->assertSame($proposed, $minted->json('data.property_uid'));

        // When the identity already exists, the proposed uid is ignored.
        $reproposed = (string) Str::uuid7();
        $matched = $this->resolve(['scheme_number' => 'S1', 'unit_number' => '1', 'address' => 'A']);
        $again = $this->resolve(['scheme_number' => 'S1', 'unit_number' => '1', 'address' => 'B', 'proposed_uid' => $reproposed]);

        $this->assertSame($matched->json('data.property_uid'), $again->json('data.property_uid'));
        $this->assertNotSame($reproposed, $again->json('data.property_uid'));
    }

    #[Test]
    public function it_rejects_a_resolve_with_no_identity(): void
    {
        $this->actingUser();

        $this->resolve([])->assertStatus(422)->assertJsonValidationErrors('address');
    }

    #[Test]
    public function it_rejects_a_proposed_uid_that_is_not_a_uuid(): void
    {
        $this->actingUser();

        $this->resolve(['address' => 'A', 'proposed_uid' => 'not-a-uuid'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('proposed_uid');
    }

    #[Test]
    public function it_requires_authentication(): void
    {
        $this->postJson('/registry/resolve', ['address' => 'A'])->assertStatus(401);
    }

    #[Test]
    public function it_mints_a_registry_uid_when_a_property_is_created(): void
    {
        $user = User::factory()->create();

        $property = Property::query()->create([
            'user_id' => $user->id,
            'address' => 'Unit 4, New Build',
            'scheme_number' => 'SS444/2024',
            'unit_number' => '4',
        ]);

        $this->assertNotNull($property->property_uid);
        $this->assertTrue(RegistryProperty::query()->where('uid', $property->property_uid)->exists());
    }

    #[Test]
    public function it_has_no_pip_foreign_keys_into_the_registry(): void
    {
        $rows = DB::select(
            <<<'SQL'
            SELECT tc.table_schema, tc.table_name, tc.constraint_name
            FROM information_schema.table_constraints tc
            JOIN information_schema.constraint_column_usage ccu
              ON ccu.constraint_name = tc.constraint_name
             AND ccu.constraint_schema = tc.constraint_schema
            WHERE tc.constraint_type = 'FOREIGN KEY'
              AND ccu.table_schema = 'registry'
              AND tc.table_schema <> 'registry'
            SQL,
        );

        $this->assertSame([], $rows, 'A non-registry table must never hold a foreign key into the registry (E §3.5).');
    }

    #[Test]
    public function it_has_a_reversible_registry_migration(): void
    {
        $migration = require database_path('migrations/2026_08_15_000001_create_registry_tables.php');

        $migration->down();
        $this->assertNull(DB::scalar("SELECT to_regclass('registry.properties')"));
        $this->assertNull(DB::scalar("SELECT to_regclass('registry.property_aliases')"));
        $this->assertNull(DB::scalar("SELECT to_regclass('registry.merge_log')"));

        $migration->up();
        $this->assertNotNull(DB::scalar("SELECT to_regclass('registry.properties')"));
        $this->assertNotNull(DB::scalar("SELECT to_regclass('registry.property_aliases')"));
        $this->assertNotNull(DB::scalar("SELECT to_regclass('registry.merge_log')"));
    }
}
