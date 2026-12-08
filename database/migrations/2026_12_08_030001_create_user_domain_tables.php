<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('username', 50)->nullable()->unique();
            $table->string('display_name', 80);
            $table->text('bio')->nullable();
            $table->string('avatar_url')->nullable();
            $table->string('avatar_disk', 30)->default('public');
            $table->string('country_code', 8)->nullable();
            $table->string('english_level', 30)->default('beginner');
            $table->string('native_language', 40)->nullable();
            $table->unsignedSmallInteger('daily_goal_minutes')->default(15);
            $table->timestamps();
        });

        Schema::create('user_statistics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('total_xp')->default(0);
            $table->unsignedInteger('current_level')->default(1);
            $table->unsignedInteger('lessons_completed')->default(0);
            $table->unsignedInteger('questions_answered')->default(0);
            $table->unsignedInteger('questions_correct')->default(0);
            $table->unsignedInteger('matches_played')->default(0);
            $table->unsignedInteger('matches_won')->default(0);
            $table->unsignedInteger('matches_lost')->default(0);
            $table->unsignedInteger('matches_drawn')->default(0);
            $table->unsignedInteger('boss_wins')->default(0);
            $table->unsignedInteger('total_study_minutes')->default(0);
            $table->timestamp('last_studied_at')->nullable();
            $table->timestamps();
        });

        Schema::create('user_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('preferred_difficulty', 20)->default('medium');
            $table->boolean('sound_enabled')->default(true);
            $table->boolean('daily_reminders')->default(true);
            $table->boolean('match_alerts')->default(true);
            $table->boolean('reduced_motion')->default(false);
            $table->string('locale', 16)->default('en');
            $table->string('timezone', 64)->default('UTC');
            $table->timestamps();
        });

        Schema::create('oauth_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('provider', 32);
            $table->string('provider_user_id', 191);
            $table->string('provider_email', 191)->nullable();
            $table->string('avatar_url')->nullable();
            $table->text('access_token_encrypted')->nullable();
            $table->text('refresh_token_encrypted')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'provider_user_id']);
            $table->index(['user_id', 'provider']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oauth_accounts');
        Schema::dropIfExists('user_preferences');
        Schema::dropIfExists('user_statistics');
        Schema::dropIfExists('user_profiles');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });
    }
};
