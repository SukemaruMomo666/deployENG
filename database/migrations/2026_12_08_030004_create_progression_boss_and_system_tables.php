<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xp_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('idempotency_key', 140)->unique();
            $table->string('source_type', 60);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->integer('xp_delta');
            $table->integer('gems_delta')->default(0);
            $table->unsignedInteger('balance_after_xp');
            $table->string('description', 200);
            $table->json('metadata_json')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['source_type', 'source_id']);
        });

        Schema::create('user_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tier_id')->constrained('tiers')->cascadeOnDelete();
            $table->timestamp('achieved_at')->useCurrent();
            $table->unsignedInteger('xp_at_achievement')->default(0);
            $table->boolean('is_current')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'is_current']);
        });

        Schema::create('daily_streaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('activity_date');
            $table->unsignedInteger('xp_earned')->default(0);
            $table->unsignedInteger('sessions_completed')->default(0);
            $table->unsignedInteger('streak_count')->default(1);
            $table->timestamps();

            $table->unique(['user_id', 'activity_date']);
        });

        Schema::create('leaderboard_seasons', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'starts_at']);
        });

        Schema::create('leaderboard_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leaderboard_season_id')->constrained('leaderboard_seasons')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tier_id')->nullable()->constrained('tiers')->nullOnDelete();
            $table->unsignedInteger('season_xp')->default(0);
            $table->unsignedInteger('wins')->default(0);
            $table->unsignedInteger('losses')->default(0);
            $table->unsignedInteger('draws')->default(0);
            $table->unsignedInteger('rank_position')->nullable();
            $table->timestamps();

            $table->unique(['leaderboard_season_id', 'user_id']);
            $table->index(['leaderboard_season_id', 'season_xp']);
        });

        Schema::table('boss_scenarios', function (Blueprint $table) {
            if (! Schema::hasColumn('boss_scenarios', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        Schema::create('boss_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('boss_session_id')->constrained('boss_sessions')->cascadeOnDelete();
            $table->string('sender', 24);
            $table->text('content');
            $table->unsignedInteger('turn_number')->default(1);
            $table->integer('score_delta')->default(0);
            $table->json('feedback_json')->nullable();
            $table->timestamps();

            $table->index(['boss_session_id', 'turn_number']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 80);
            $table->string('category', 40)->default('system');
            $table->string('title', 160);
            $table->text('message');
            $table->string('action_url')->nullable();
            $table->json('data_json')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at', 'created_at']);
        });

        Schema::create('ai_generation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('provider', 40)->default('gemini');
            $table->string('model', 80);
            $table->string('feature', 60);
            $table->string('prompt_hash', 64)->index();
            $table->json('request_payload_json');
            $table->json('response_summary_json')->nullable();
            $table->string('status', 24)->default('success');
            $table->unsignedInteger('latency_ms')->default(0);
            $table->unsignedInteger('tokens_used')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['feature', 'status']);
        });

        Schema::table('user_quests', function (Blueprint $table) {
            if (! Schema::hasColumn('user_quests', 'claim_idempotency_key')) {
                $table->string('claim_idempotency_key', 120)->nullable()->unique()->after('claimed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('user_quests', function (Blueprint $table) {
            if (Schema::hasColumn('user_quests', 'claim_idempotency_key')) {
                $table->dropUnique(['claim_idempotency_key']);
                $table->dropColumn('claim_idempotency_key');
            }
        });

        Schema::dropIfExists('ai_generation_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('boss_messages');

        Schema::table('boss_scenarios', function (Blueprint $table) {
            if (Schema::hasColumn('boss_scenarios', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });

        Schema::dropIfExists('leaderboard_entries');
        Schema::dropIfExists('leaderboard_seasons');
        Schema::dropIfExists('daily_streaks');
        Schema::dropIfExists('user_tiers');
        Schema::dropIfExists('xp_transactions');
    }
};
