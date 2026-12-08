<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('streak_freezes')->default(2)->after('longest_streak');
            $table->timestamp('last_streak_recovery_at')->nullable()->after('streak_freezes');
        });

        Schema::table('daily_streaks', function (Blueprint $table) {
            $table->string('timezone', 64)->default('UTC')->after('streak_count');
            $table->boolean('recovered')->default(false)->after('timezone');
        });

        Schema::table('quests', function (Blueprint $table) {
            $table->string('period', 16)->default('daily')->after('is_daily');
        });

        Schema::table('user_quests', function (Blueprint $table) {
            $table->string('period_key', 24)->nullable()->after('quest_date');
            $table->index('period_key');
        });

        Schema::table('user_achievements', function (Blueprint $table) {
            $table->timestamp('claimed_at')->nullable()->after('unlocked_at');
            $table->string('claim_idempotency_key', 120)->nullable()->unique()->after('claimed_at');
        });

        Schema::table('leaderboard_seasons', function (Blueprint $table) {
            $table->string('period_type', 16)->default('weekly')->after('name');
            $table->string('timezone', 64)->default('UTC')->after('ends_at');
            $table->timestamp('archived_at')->nullable()->after('is_active');
        });

        Schema::create('user_friendships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('friend_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('accepted');
            $table->timestamps();

            $table->unique(['user_id', 'friend_id']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_friendships');

        Schema::table('leaderboard_seasons', function (Blueprint $table) {
            $table->dropColumn(['period_type', 'timezone', 'archived_at']);
        });

        Schema::table('user_achievements', function (Blueprint $table) {
            $table->dropUnique(['claim_idempotency_key']);
            $table->dropColumn(['claimed_at', 'claim_idempotency_key']);
        });

        Schema::table('user_quests', function (Blueprint $table) {
            $table->dropIndex(['period_key']);
            $table->dropColumn('period_key');
        });

        Schema::table('quests', function (Blueprint $table) {
            $table->dropColumn('period');
        });

        Schema::table('daily_streaks', function (Blueprint $table) {
            $table->dropColumn(['timezone', 'recovered']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['streak_freezes', 'last_streak_recovery_at']);
        });
    }
};
