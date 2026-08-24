<?php

namespace Tests\Functional\Api;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

class AuthTest extends FunctionalTestCase
{
    #[Test]
    public function the_health_endpoint_is_green(): void
    {
        $this->getJson('/up')->assertOk();
    }

    #[Test]
    public function unauthenticated_request_is_rejected(): void
    {
        $this->getJson('/api/v1/tax-entities')->assertUnauthorized();
    }

    #[Test]
    public function user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'login@tax.local',
            'password' => Hash::make('correct-horse'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'login@tax.local',
            'password' => 'correct-horse',
        ])
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', 'login@tax.local');
    }

    #[Test]
    public function login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'login@tax.local',
            'password' => Hash::make('correct-horse'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'login@tax.local',
            'password' => 'wrong-password',
        ])->assertStatus(422);
    }

    #[Test]
    public function inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'inactive@tax.local',
            'password' => Hash::make('correct-horse'),
            'is_active' => false,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'inactive@tax.local',
            'password' => 'correct-horse',
        ])->assertStatus(422);
    }

    #[Test]
    public function authenticated_user_can_fetch_their_profile(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/auth/user')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.is_admin', false)
            ->assertJsonPath('data.is_active', true);
    }

    #[Test]
    public function logout_returns_ok(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logged out');
    }

    #[Test]
    public function csrf_cookie_is_namespaced_to_this_system(): void
    {
        $cookies = collect($this->get('/sanctum/csrf-cookie')->headers->getCookies())
            ->map(fn ($cookie) => $cookie->getName());

        $this->assertTrue($cookies->contains('tax-xsrf-token'));
        $this->assertFalse($cookies->contains('XSRF-TOKEN'));
    }
}
