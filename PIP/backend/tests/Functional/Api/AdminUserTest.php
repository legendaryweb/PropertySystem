<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function non_admin_cannot_access_user_admin_endpoints(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/users')->assertForbidden();

        $this->postJson('/api/v1/admin/users', [
            'name' => 'Someone',
            'email' => 'someone@pip.local',
            'password' => 'password123',
        ])->assertForbidden();

        $this->patchJson("/api/v1/admin/users/{$user->id}", ['name' => 'Renamed'])->assertForbidden();
    }

    #[Test]
    public function admin_can_list_and_create_users(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/users')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $response = $this->postJson('/api/v1/admin/users', [
            'name' => 'Jane Partner',
            'email' => 'jane@pip.local',
            'password' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Jane Partner')
            ->assertJsonPath('data.is_admin', false)
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('users', [
            'email' => 'jane@pip.local',
            'is_admin' => false,
            'is_active' => true,
        ]);
    }

    #[Test]
    public function admin_can_disable_a_user(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create(['password' => 'correct-horse-battery']);
        Sanctum::actingAs($admin);

        $this->patchJson("/api/v1/admin/users/{$user->id}", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => false]);

        $this->assertFalse(Auth::guard('web')->attempt([
            'email' => $user->email,
            'password' => 'correct-horse-battery',
            'is_active' => true,
        ]));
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
    public function newly_created_user_sees_shared_intelligence(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Sanctum::actingAs($admin);

        $property = Property::query()->create([
            'user_id' => $admin->id,
            'address' => 'Shared Unit 7',
            'listing_price' => 1_250_000,
        ]);

        $create = $this->postJson('/api/v1/admin/users', [
            'name' => 'Second User',
            'email' => 'second@pip.local',
            'password' => 'password123',
        ])->assertCreated();

        $secondUser = User::findOrFail($create->json('data.id'));
        Sanctum::actingAs($secondUser);

        $this->getJson('/api/v1/properties')
            ->assertOk()
            ->assertJsonFragment(['id' => $property->id, 'address' => 'Shared Unit 7']);

        $this->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('properties', 1);
    }
}
