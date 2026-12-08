<?php

namespace Tests\Feature\V1;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class V1UserProfileAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_user_can_read_update_profile_upload_avatar_and_read_stats_tier_and_history(): void
    {
        Storage::fake('public');
        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();

        $this->actingAs($learner)
            ->getJson('/api/v1/users/me/profile')
            ->assertOk()
            ->assertJsonPath('user.email', 'learner@englisharena.test');

        $this->actingAs($learner)
            ->patchJson('/api/v1/users/me/profile', [
                'display_name' => 'Alex OwlScholar',
                'bio' => 'Practicing verbs daily!',
                'english_level' => 'intermediate',
                'daily_goal_minutes' => 25,
                'sound_enabled' => false,
                // Tamper fields must never elevate privilege or XP
                'xp' => 999999,
                'role' => 'admin',
            ])
            ->assertOk()
            ->assertJsonPath('user.profile.display_name', 'Alex OwlScholar')
            ->assertJsonPath('user.profile.daily_goal_minutes', 25)
            ->assertJsonPath('user.preferences.sound_enabled', false)
            ->assertJsonPath('user.role', 'learner');

        $this->assertNotEquals(999999, $learner->fresh()->xp);
        $this->assertEquals('learner', $learner->fresh()->role);

        $avatarUpload = UploadedFile::fake()->image('arlo.png', 160, 160);
        $avatarRes = $this->actingAs($learner)
            ->post('/api/v1/users/me/avatar', [
                'avatar' => $avatarUpload,
            ]);
        $avatarRes->assertOk()->assertJsonStructure(['avatar_url', 'user']);

        $this->actingAs($learner)
            ->getJson('/api/v1/users/me/statistics')
            ->assertOk()
            ->assertJsonStructure(['statistics' => ['total_xp', 'current_level', 'matches_played', 'accuracy_percent']]);

        $this->actingAs($learner)
            ->getJson('/api/v1/users/me/tier')
            ->assertOk()
            ->assertJsonStructure(['xp', 'level', 'current_tier', 'next_tier', 'xp_to_next_tier']);

        $this->actingAs($learner)
            ->getJson('/api/v1/users/me/history')
            ->assertOk()
            ->assertJsonStructure(['attempts', 'xp_transactions']);
    }

    public function test_user_cannot_access_or_modify_another_users_private_profile_or_statistics(): void
    {
        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();
        $rival = User::where('email', 'rival@englisharena.test')->firstOrFail();
        $admin = User::where('email', 'admin@englisharena.test')->firstOrFail();

        $this->actingAs($learner)
            ->getJson("/api/v1/users/{$rival->id}/profile")
            ->assertForbidden();

        $this->actingAs($learner)
            ->patchJson("/api/v1/users/{$rival->id}/profile", ['bio' => 'hacked'])
            ->assertForbidden();

        $this->actingAs($learner)
            ->getJson("/api/v1/users/{$rival->id}/statistics")
            ->assertForbidden();

        $this->actingAs($learner)
            ->getJson("/api/v1/users/{$rival->id}/history")
            ->assertForbidden();

        // Admin policy permits cross-user inspection
        $this->actingAs($admin)
            ->getJson("/api/v1/users/{$rival->id}/profile")
            ->assertOk()
            ->assertJsonPath('user.id', $rival->id);
    }
}
