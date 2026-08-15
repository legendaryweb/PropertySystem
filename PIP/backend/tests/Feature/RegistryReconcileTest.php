<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\Registry\RegistryProperty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Phase 3.1 — `registry:reconcile` migrates PIP's provisional uids into the
 * registry without churning stable uids (deliverable E §3.6).
 */
class RegistryReconcileTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_adopts_a_legacy_provisional_uid_into_the_registry(): void
    {
        $user = User::factory()->create();
        $legacyUid = (string) Str::uuid7();

        // Created before the registry was live: the model's creating hook is
        // disabled to simulate a Phase 2.4 provisional uid.
        $property = Property::withoutEvents(fn () => Property::query()->create([
            'user_id' => $user->id,
            'address' => 'Unit 7, Legacy Estate',
            'scheme_number' => 'SS900/2010',
            'unit_number' => '7',
            'property_uid' => $legacyUid,
        ]));

        $this->assertSame(0, RegistryProperty::query()->count());

        $this->artisan('registry:reconcile')->assertSuccessful();

        $this->assertSame(1, RegistryProperty::query()->count());
        $this->assertNotNull(RegistryProperty::query()->where('uid', $legacyUid)->first());
        $this->assertSame($legacyUid, $property->fresh()->property_uid);
    }

    #[Test]
    public function it_is_idempotent(): void
    {
        $user = User::factory()->create();
        $legacyUid = (string) Str::uuid7();

        Property::withoutEvents(fn () => Property::query()->create([
            'user_id' => $user->id,
            'address' => 'Unit 9, Legacy Estate',
            'scheme_number' => 'SS901/2010',
            'unit_number' => '9',
            'property_uid' => $legacyUid,
        ]));

        $this->artisan('registry:reconcile')->assertSuccessful();
        $this->artisan('registry:reconcile')->assertSuccessful();

        $this->assertSame(1, RegistryProperty::query()->count());
    }
}
