<?php

namespace Tests\Functional\Api;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\FunctionalTestCase;

final class AdminUserTest extends FunctionalTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function non_admin_cannot_access_user_admin_endpoints(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/admin/users')->assertForbidden();
    }

    #[Test]
    public function admin_can_list_and_create_users(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/users')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->postJson('/api/v1/admin/users', [
            'name' => 'Jane Partner',
            'email' => 'jane@pmd.local',
            'password' => 'password123',
        ])->assertCreated()
            ->assertJsonPath('data.email', 'jane@pmd.local')
            ->assertJsonPath('data.is_admin', false);

        $this->assertDatabaseHas('users', [
            'email' => 'jane@pmd.local',
            'is_admin' => false,
        ]);
    }

    #[Test]
    public function admin_can_reset_a_users_password(): void
    {
        $admin = User::factory()->admin()->create();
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
    public function creating_a_user_does_not_grant_sight_of_existing_property_data(): void
    {
        $adminWorld = $this->ownerWithEntity('company', 'Secret Holdings');
        $adminWorld['user']->update(['is_admin' => true]);
        Sanctum::actingAs($adminWorld['user']);

        $create = $this->postJson('/api/v1/admin/users', [
            'name' => 'Second User',
            'email' => 'second@pmd.local',
            'password' => 'password123',
        ])->assertCreated();

        Sanctum::actingAs(User::query()->findOrFail($create->json('data.id')));
        $this->getJson('/api/v1/ownership-entities')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/ownership-entities/{$adminWorld['entity']->id}")->assertNotFound();
    }
}
