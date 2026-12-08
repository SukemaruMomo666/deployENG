<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\StreakService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_user_can_register_login_fetch_profile_and_logout(): void
    {
        $register = $this->postJson('/api/auth/register', [
            'name' => 'Samira Learner',
            'email' => 'samira@example.com',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ]);

        $register->assertCreated()
            ->assertJsonPath('user.name', 'Samira Learner')
            ->assertJsonPath('user.tier.name', 'Novice')
            ->assertJsonPath('user.daily_streak', 0)
            ->assertJsonPath('user.longest_streak', 0)
            ->assertJsonPath('user.streak_active_today', false)
            ->assertJsonStructure(['token', 'user']);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'samira@example.com',
            'password' => 'SecretPass123!',
        ]);
        $login->assertOk();
        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'samira@example.com')
            ->assertJsonPath('user.streak_active_today', false);

        // Recording actual learning activity ignites the streak flame cleanly
        $samira = User::where('email', 'samira@example.com')->firstOrFail();
        app(StreakService::class)->recordActivity($samira, 20);

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.daily_streak', 1)
            ->assertJsonPath('user.streak_active_today', true);

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk();
    }

    public function test_invalid_login_fails_and_oauth_status_reports_honestly(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'learner@englisharena.test',
            'password' => 'wrong-password',
        ])->assertUnauthorized();

        $this->getJson('/api/auth/oauth-status')
            ->assertOk()
            ->assertJsonStructure(['google_configured']);
    }
}
