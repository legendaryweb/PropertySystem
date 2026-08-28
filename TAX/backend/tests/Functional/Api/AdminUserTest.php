<?php

namespace Tests\Functional\Api;

use App\Models\TaxEntity;
use App\Models\TaxProfile;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

final class AdminUserTest extends FunctionalTestCase
{
    #[Test]
    public function non_admin_cannot_access_user_admin_endpoints(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/users')->assertForbidden();
    }

    #[Test]
    public function admin_can_list_and_create_users(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/users')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->postJson('/api/v1/admin/users', [
            'name' => 'Jane Partner',
            'email' => 'jane@tax.local',
            'password' => 'password123',
        ])->assertCreated()
            ->assertJsonPath('data.email', 'jane@tax.local')
            ->assertJsonPath('data.is_admin', false);

        $this->assertDatabaseHas('users', [
            'email' => 'jane@tax.local',
            'is_admin' => false,
        ]);
    }

    #[Test]
    public function admin_can_reset_a_users_password(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create(['password' => 'old-password']);
        Sanctum::actingAs($admin);

        $this->postJson("/api/v1/admin/users/{$user->id}/reset-password", [
            'password' => 'brand-new-password',
        ])->assertOk();

        $this->assertTrue(Auth::guard('web')->attempt([
            'email' => $user->email,
            'password' => 'brand-new-password',
            'is_active' => true,
        ]));
    }

    #[Test]
    public function creating_a_user_does_not_grant_sight_of_existing_tax_data(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $entity = TaxEntity::factory()->create(['created_by' => $admin->id, 'name' => 'Secret Trust']);
        $profile = TaxProfile::factory()->create(['tax_entity_id' => $entity->id]);
        $profile->grants()->create(['user_id' => $admin->id, 'grant_level' => 'owner']);

        Sanctum::actingAs($admin);
        $create = $this->postJson('/api/v1/admin/users', [
            'name' => 'Second User',
            'email' => 'second@tax.local',
            'password' => 'password123',
        ])->assertCreated();

        $second = User::query()->findOrFail($create->json('data.id'));
        Sanctum::actingAs($second);

        $this->getJson('/api/v1/tax-entities')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/tax-profiles/{$profile->id}")->assertNotFound();
    }

    #[Test]
    public function tax_ensure_admin_creates_the_login(): void
    {
        $this->artisan('tax:ensure-admin')->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'email' => 'admin@tax.local',
            'is_admin' => true,
            'is_active' => true,
        ]);
    }
}
