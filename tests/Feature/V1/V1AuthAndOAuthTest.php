<?php

namespace Tests\Feature\V1;

use App\Models\OauthAccount;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class V1AuthAndOAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_unauthenticated_requests_to_v1_protected_routes_return_401(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->getJson('/api/v1/users/me/profile')->assertUnauthorized();
        $this->getJson('/api/v1/quests')->assertUnauthorized();
        $this->getJson('/api/v1/admin/overview')->assertUnauthorized();
    }

    public function test_spa_cookie_registration_login_me_and_logout_flow(): void
    {
        $csrf = $this->get('/sanctum/csrf-cookie');
        $csrf->assertNoContent();

        $register = $this->withHeaders(['Origin' => 'http://localhost:5173'])
            ->postJson('/api/v1/auth/register', [
                'name' => 'Maya Lin',
                'email' => 'maya.v1@example.com',
                'password' => 'StrongPass123!',
                'password_confirmation' => 'StrongPass123!',
                'english_level' => 'intermediate',
            ]);

        $register->assertCreated()
            ->assertJsonPath('auth_mode', 'sanctum_cookie')
            ->assertJsonPath('user.email', 'maya.v1@example.com')
            ->assertJsonPath('user.profile.english_level', 'intermediate');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $register->json('user.id'),
        ]);

        $this->withHeaders(['Origin' => 'http://localhost:5173'])
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->app['auth']->forgetGuards();

        $this->withHeaders(['Origin' => 'http://localhost:5173'])
            ->postJson('/api/v1/auth/login', [
                'email' => 'maya.v1@example.com',
                'password' => 'StrongPass123!',
            ])
            ->assertOk()
            ->assertJsonPath('user.name', 'Maya Lin');

        $this->withHeaders(['Origin' => 'http://localhost:5173'])
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'maya.v1@example.com');
    }

    public function test_password_reset_and_session_management(): void
    {
        $user = User::where('email', 'learner@englisharena.test')->firstOrFail();

        $forgot = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => $user->email,
        ]);
        $forgot->assertOk();

        $resetToken = $forgot->json('testing_reset_token');
        $this->assertNotEmpty($resetToken);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $resetToken,
            'email' => $user->email,
            'password' => 'NewSecret123!',
            'password_confirmation' => 'NewSecret123!',
        ])->assertOk();

        $this->assertTrue(Hash::check('NewSecret123!', $user->fresh()->password));

        DB::table('sessions')->insert([
            'id' => 'dummy-session-123',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/auth/sessions')
            ->assertOk()
            ->assertJsonFragment(['id' => 'dummy-session-123']);

        $this->actingAs($user)
            ->deleteJson('/api/v1/auth/sessions/dummy-session-123')
            ->assertOk();

        $this->assertDatabaseMissing('sessions', ['id' => 'dummy-session-123']);
    }

    public function test_google_oauth_returns_503_when_unconfigured_and_links_account_when_configured(): void
    {
        Config::set('services.google.client_id', null);
        Config::set('services.google.client_secret', null);

        $this->getJson('/api/v1/auth/google/redirect')->assertStatus(503);
        $this->getJson('/api/v1/auth/google/callback')->assertStatus(503);

        Config::set('services.google.client_id', 'test-client-id');
        Config::set('services.google.client_secret', 'test-client-secret');

        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->token = 'google-access-token';
        $socialiteUser->refreshToken = 'google-refresh-token';
        $socialiteUser->expiresIn = 3600;
        $socialiteUser->shouldReceive('getId')->andReturn('google-uid-999');
        $socialiteUser->shouldReceive('getEmail')->andReturn('learner@englisharena.test');
        $socialiteUser->shouldReceive('getName')->andReturn('Alex Rivera');
        $socialiteUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar.png');

        $provider = Mockery::mock();
        $provider->shouldReceive('stateless')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $response = $this->get('/api/v1/auth/google/callback');
        $response->assertRedirect();
        $this->assertStringContainsString('oauth=success', (string) $response->headers->get('Location'));
        $this->assertStringNotContainsString('token=', (string) $response->headers->get('Location'));

        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();
        $this->assertTrue(
            OauthAccount::where('user_id', $learner->id)
                ->where('provider', 'google')
                ->where('provider_user_id', 'google-uid-999')
                ->exists()
        );
    }
}
